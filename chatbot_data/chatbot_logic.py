# chatbot_logic.py  <- FINAL FIXED VERSION
import os
import joblib
import re
import pandas as pd

BASE_DIR = os.path.abspath(os.path.dirname(__file__))

# --------------------------------------------------------------
# 1. Load Model & Data
# --------------------------------------------------------------
try:
    model      = joblib.load(os.path.join(BASE_DIR, 'intent_model.joblib'))
    vectorizer = joblib.load(os.path.join(BASE_DIR, 'vectorizer.joblib'))
    price_df   = pd.read_csv(os.path.join(BASE_DIR, 'clean_prices.csv'))
    prod_df    = pd.read_csv(os.path.join(BASE_DIR, 'clean_production.csv'))
except FileNotFoundError as e:
    print(f"CRITICAL ERROR: Missing file - {e}")
    # Prevent crash on import, but bot won't work well
    price_df = pd.DataFrame(columns=['year', 'month', 'Commodity_clean', 'price'])
    prod_df = pd.DataFrame(columns=['Crop_clean', 'Year', 'Production'])

# --------------------------------------------------------------
# 2. Prepare Data Dictionaries
# --------------------------------------------------------------
# Sort by year/month descending to get latest prices
latest = price_df.sort_values(['year', 'month'], ascending=False).drop_duplicates('Commodity_clean')
crop_price = dict(zip(latest['Commodity_clean'], latest['price']))

crop_prod = {}
for _, r in prod_df.iterrows():
    crop_prod[(r['Crop_clean'], str(r['Year']))] = r['Production']

# Crop lists (Filter out short/empty names)
all_crops_original = sorted({*crop_price.keys(), *[k[0] for k in crop_prod.keys()]})
all_crops_original = [c for c in all_crops_original if isinstance(c, str) and len(c) > 1]
all_crops_lower    = [c.lower() for c in all_crops_original]
crop_name_map      = dict(zip(all_crops_lower, all_crops_original))

print(f"Chatbot ready – {len(all_crops_original)} crops loaded")

# Export these for app.py
__all__ = [
    'model', 'vectorizer', 'crop_price', 'crop_prod',
    'all_crops_original', 'all_crops_lower',
    'extract_crops', 'extract_year', 'is_all_variants_request', 'get_price_info'
]

# --------------------------------------------------------------
# 3. Logic Functions (FIXED)
# --------------------------------------------------------------

# Stopwords to ignore so they don't match partial crop names
STOP_WORDS = {
    'price', 'prices', 'cost', 'costs', 'value', 'market', 'markets',
    'show', 'tell', 'me', 'give', 'what', 'is', 'are', 'the', 'of', 'in', 'for',
    'how', 'much', 'many', 'i', 'want', 'buy', 'sell', 'production', 'trend', 'compare'
}

def extract_crops(text, crop_list_lower):
    """
    Finds crops in text using two methods:
    1. Exact Phrase Match (Whole Word): Finds "dry maize" in "price of dry maize".
    2. Token Match: Finds "dry maize" if user just types "maize".
    """
    text = text.lower()
    found_crops = set()
    
    # --- Method 1: Exact Phrase Match (High Precision) ---
    # Looks for the full crop name as a distinct phrase in the text.
    # \b ensures "rice" does NOT match "price".
    for crop in crop_list_lower:
        # Use regex with word boundaries
        # Escape regex chars in crop name (like parens)
        pattern = r'(?:^|[\s\W])' + re.escape(crop) + r'(?:$|[\s\W])'
        if re.search(pattern, text):
            found_crops.add(crop)

    # --- Method 2: Keyword/Token Match (High Recall) ---
    # If user types "maize", we want to find "dry maize", "green maize", etc.
    tokens = re.findall(r'\w+', text)
    valid_tokens = [t for t in tokens if t not in STOP_WORDS and len(t) > 2]

    for token in valid_tokens:
        # Prepare search terms: token itself + singular version (goats -> goat)
        search_terms = [token]
        if token.endswith('s'):
            search_terms.append(token[:-1])
        
        for term in search_terms:
            # Create a pattern that looks for the TOKEN as a whole word inside the CROP NAME
            # e.g. If term is "maize", it matches "dry maize" (because "maize" is a word in it)
            # but it won't match "maizemeal" (if that was a word) without boundaries if we are strict.
            term_pattern = r'\b' + re.escape(term) + r'\b'
            
            for crop in crop_list_lower:
                if re.search(term_pattern, crop):
                    found_crops.add(crop)

    # Map back to original Title Case names
    results = [crop_name_map.get(c, c.title()) for c in found_crops]
    return sorted(list(set(results)))


def extract_year(text):
    m = re.search(r'\b(20\d{2})\b', text)
    return m.group(1) if m else None


def is_all_variants_request(text):
    return any(w in text.lower() for w in {"all", "types", "aina", "kila", "kinds", "varieties", "zote"})


def get_price_info(base_crop, ask_all=False):
    base = base_crop.lower()
    
    # If the crop found is already a specific variant (e.g., "dry maize"),
    # we just return that price.
    if base in crop_price:
        return {base_crop: crop_price[base]}
    
    # If exact match missing (unlikely with improved extract), fallback
    return {base_crop: "N/A"}