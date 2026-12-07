import os
import sys
import json
import torch
import numpy as np
from PIL import Image
from torchvision import models, transforms

def main():
    if len(sys.argv) < 4:
        print(json.dumps({
            "ok": False,
            "error": "Usage: python predict_bridge_torch.py image_path model_path labels_path"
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

    num_classes = len(class_names)
    device = torch.device("cuda" if torch.cuda.is_available() else "cpu")

    checkpoint = torch.load(model_path, map_location=device)

    state_dict = checkpoint["state_dict"] if "state_dict" in checkpoint else checkpoint

    model = models.mobilenet_v3_large(weights=None)

    in_features = model.classifier[3].in_features
    model.classifier[3] = torch.nn.Linear(in_features, num_classes)

    model.load_state_dict(state_dict, strict=False)

    model.to(device)
    model.eval()

    transform = transforms.Compose([
        transforms.Resize((224, 224)),
        transforms.ToTensor(),
        transforms.Normalize(
            mean=[0.485, 0.456, 0.406],
            std=[0.229, 0.224, 0.225]
        )
    ])

    image = Image.open(img_path).convert("RGB")
    x = transform(image).unsqueeze(0).to(device)

    with torch.no_grad():
        output = model(x)
        probs = torch.softmax(output, dim=1)[0].cpu().numpy()

    idx = int(np.argmax(probs))

    output_json = {
        "ok": True,
        "predicted": class_names[idx],
        "confidence": float(probs[idx]),
        "all_probabilities": {
            class_names[i]: float(probs[i]) for i in range(len(class_names))
        }
    }

    print(json.dumps(output_json, ensure_ascii=False))

if __name__ == "__main__":
    main()