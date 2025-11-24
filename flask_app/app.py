# flask_app/app.py
import os, sys
from flask import Flask, request, jsonify
from flask_cors import CORS
import pandas as pd
import joblib

# --------------------------------------------------------------
# 1. Add chatbot_data to Python path
# --------------------------------------------------------------
CHATBOT_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', 'chatbot_data'))
if CHATBOT_DIR not in sys.path:
    sys.path.insert(0, CHATBOT_DIR)

# --------------------------------------------------------------
# 2. Import chatbot logic (updated names)
# --------------------------------------------------------------
from chatbot_logic import (
    model, vectorizer, crop_price, crop_prod,
    all_crops_original as all_crops,      # original case for display
    all_crops_lower,                      # lowercase for matching
    extract_crops, extract_year, is_all_variants_request, get_price_info
)

app = Flask(__name__)
CORS(app)

# --------------------------------------------------------------
# 3. Sessions
# --------------------------------------------------------------
sessions = {}

# --------------------------------------------------------------
# 4. Helper – reload prices if needed
# --------------------------------------------------------------
def load_prices_csv():
    return pd.read_csv(os.path.join(CHATBOT_DIR, 'clean_prices.csv'))

# --------------------------------------------------------------
# 5. /chat endpoint
# --------------------------------------------------------------
@app.route('/chat', methods=['POST'])
def chat():
    data = request.get_json()
    query = data.get('query', '').strip()
    sid   = data.get('session_id', 'default')

    if sid not in sessions:
        sessions[sid] = {"last_crops": []}
    ctx = sessions[sid]

    # Predict intent
    vec    = vectorizer.transform([query])
    intent = model.predict(vec)[0]

    # Extract crops using LOWERCASE list
    crops = extract_crops(query, all_crops_lower) or ctx.get("last_crops", [])
    ctx["last_crops"] = crops

    lines = []

    # ------------------------------------------------------------------
    # PRICE
    # ------------------------------------------------------------------
    if intent == "get_price":
        if not crops:
            lines.append("Which crop would you like the price for?")
        else:
            ask_all = is_all_variants_request(query)
            for c in crops:
                info = get_price_info(c, ask_all)
                for name, price in info.items():
                    if price != "N/A":
                        lines.append(f"**{name}** – **{price} KES/kg**")
                    else:
                        lines.append(f"**{name}** – Data not available")

    # ------------------------------------------------------------------
    # PRODUCTION
    # ------------------------------------------------------------------
    elif intent == "get_production":
        year = extract_year(query)
        if not crops or not year:
            lines.append("Please give me a **crop** and a **year** (e.g. 2021).")
        else:
            for c in crops:
                val = crop_prod.get((c, year))
                if val is not None:
                    lines.append(f"**{c}** in **{year}**: **{val:,.0f} tonnes**")
                else:
                    lines.append(f"No data for **{c}** in **{year}**.")

    # ------------------------------------------------------------------
    # COMPARE
    # ------------------------------------------------------------------
    elif intent == "compare_prices":
        if len(crops) < 2:
            lines.append("Mention **two or more** crops to compare.")
        else:
            lines.append("**Price comparison:**")
            for c in crops:
                p = crop_price.get(c, "N/A")
                lines.append(f"• **{c}**: {p} KES/kg")

    # ------------------------------------------------------------------
    # TREND
    # ------------------------------------------------------------------
    elif intent == "trend":
        if not crops:
            lines.append("Which crop’s price trend do you want?")
        else:
            c = crops[0]
            df = load_prices_csv()
            df_match = df[df['Commodity_clean'] == c]
            if df_match.empty:
                lines.append(f"No price history for **{c}**.")
            else:
                lines.append(f"**Price trend for {c}:**")
                for y in sorted(df_match['year'].unique()):
                    latest = df_match[df_match['year'] == y].sort_values('month', ascending=False).iloc[0]
                    lines.append(f"{y}: **{latest['price']} KES/kg**")

    # ------------------------------------------------------------------
    # GREETING / GOODBYE / UNKNOWN
    # ------------------------------------------------------------------
    elif intent == "greeting":
        lines.append("Hello! Ask me about **prices**, **production**, **trends**, or **advice**.")
    elif intent == "goodbye":
        lines.append("Bye! Have a great day.")
    else:
        lines.append("Try: *price of maize*, *production of beans 2020*")

    resp = "\n".join(lines)

    return jsonify({
        "response": resp,
        "intents": [{"intent": intent, "probability": 0.95}]
    })

# --------------------------------------------------------------
# Run
# --------------------------------------------------------------
if __name__ == '__main__':
    print("Chatbot API → http://localhost:5000/chat")
    app.run(port=5000, debug=True)