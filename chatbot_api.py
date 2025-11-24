from flask import Flask, request, jsonify
from flask_cors import CORS
import json
import pickle
import numpy as np
import random
import nltk
from tensorflow.keras.models import load_model

app = Flask(__name__)
CORS(app)

# Load trained model + data
model = load_model("chatbot_data/chatbot_model.h5")
intents = json.loads(open("sample_data/intents.json").read())
words = pickle.load(open("chatbot_data/words.pkl", "rb"))
classes = pickle.load(open("chatbot_data/classes.pkl", "rb"))

# --- Helper Functions ---
def clean_up_sentence(sentence):
    sentence_words = nltk.word_tokenize(sentence)
    sentence_words = [word.lower() for word in sentence_words]
    return sentence_words

def bow(sentence, words, show_details=True):
    # bag of words
    sentence_words = clean_up_sentence(sentence)
    bag = [0] * len(words)
    for s in sentence_words:
        for i, w in enumerate(words):
            if w == s:
                bag[i] = 1
    return np.array(bag)

def predict_class(sentence, model):
    bow_data = bow(sentence, words, show_details=False)
    res = model.predict(np.array([bow_data]))[0]
    ERROR_THRESHOLD = 0.25
    results = [[i, r] for i, r in enumerate(res) if r > ERROR_THRESHOLD]
    results.sort(key=lambda x: x[1], reverse=True)
    return_list = []
    for r in results:
        return_list.append({"intent": classes[r[0]], "probability": str(r[1])})
    return return_list

def get_response(intents_list, intents_json):
    if len(intents_list) == 0:
        return "Sorry, I didn’t understand that."
    tag = intents_list[0]["intent"]
    for i in intents_json["intents"]:
        if i["tag"] == tag:
            return random.choice(i["responses"])
    return "Sorry, I don’t know how to respond to that."

# --- Routes ---
@app.route("/")
def home():
    return "✅ Chatbot API is running with trained model"

@app.route("/predict", methods=["POST"])
def predict():
    data = request.get_json()
    query = data.get("query", "")

    ints = predict_class(query, model)
    res = get_response(ints, intents)

    return jsonify({
        "prediction": res
    })

if __name__ == "__main__":
    app.run(port=5000, debug=True)
