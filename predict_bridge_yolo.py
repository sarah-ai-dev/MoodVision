import os
import sys
import json
from ultralytics import YOLO

def main():
    if len(sys.argv) < 4:
        print(json.dumps({
            "ok": False,
            "error": "Usage: python predict_bridge_pt.py image_path model_path labels_path"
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

    with open(labels_path, "r", encoding="utf-8") as f:
        class_names = json.load(f)["classes"]

    model = YOLO(model_path)

    results = model(img_path, verbose=False)
    result = results[0]

    probs = result.probs.data.cpu().numpy()

    idx = int(probs.argmax())
    confidence = float(probs[idx])

    output = {
        "ok": True,
        "predicted": class_names[idx],
        "confidence": confidence,
        "all_probabilities": {
            class_names[i]: float(probs[i]) for i in range(len(class_names))
        }
    }

    print(json.dumps(output, ensure_ascii=False))

if __name__ == "__main__":
    main()