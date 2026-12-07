import os
os.environ["TF_CPP_MIN_LOG_LEVEL"] = "3"
os.environ["TF_ENABLE_ONEDNN_OPTS"] = "0"

import sys
import json
import numpy as np
import tensorflow as tf

os.environ["TF_CPP_MIN_LOG_LEVEL"] = "2"

def main():
    if len(sys.argv) < 4:
        print(json.dumps({
            "ok": False,
            "error": "Usage: python predict_bridge.py image_path model_path labels_path"
        }))
        return

    img_path = sys.argv[1]
    model_path = sys.argv[2]
    labels_path = sys.argv[3]

    if not os.path.exists(img_path):
        print(json.dumps({"ok": False, "error": "Image not found"}))
        return

    if not os.path.exists(model_path):
        print(json.dumps({"ok": False, "error": "Model not found"}))
        return

    if not os.path.exists(labels_path):
        print(json.dumps({"ok": False, "error": "Labels file not found"}))
        return

    model = tf.keras.models.load_model(model_path)

    with open(labels_path, "r", encoding="utf-8") as f:
        class_names = json.load(f)["classes"]

    img = tf.keras.utils.load_img(img_path, target_size=(224, 224))
    x = tf.keras.utils.img_to_array(img)
    x = np.expand_dims(x, axis=0)

    probs = model.predict(x, verbose=0)[0]
    idx = int(np.argmax(probs))

    result = {
        "ok": True,
        "predicted": class_names[idx],
        "confidence": float(probs[idx]),
        "all_probabilities": {
            class_names[i]: float(probs[i]) for i in range(len(class_names))
        }
    }

    print(json.dumps(result, ensure_ascii=False))

if __name__ == "__main__":
    main()