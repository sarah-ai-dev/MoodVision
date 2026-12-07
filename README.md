# MoodVision
### A Transfer Learning-Based Web System for Emotion Recognition from Children's Drawings

MoodVision is an academic web application that classifies children's drawings into two categories: **Happy** and **Sad**. The application provides user accounts, child profiles, drawing uploads, prediction results, analysis history, and administrative pages.

> **Responsible-use notice:** MoodVision is an educational/research prototype. Its predictions are not a psychological or medical diagnosis and must not be treated as a definitive statement about a child's feelings. A drawing alone cannot establish a child's mental or emotional state. Use results cautiously and with appropriate adult/professional context.

## Main components

- **Web application:** PHP, HTML, CSS, JavaScript, Bootstrap
- **Database:** MySQL / MariaDB (`moodvision.sql`)
- **AI inference bridges:** Python scripts for Ultralytics YOLO classification, PyTorch MobileNetV3, and TensorFlow/Keras
- **Image input:** JPG/JPEG/PNG, with a 10 MB limit enforced by the PHP upload handler
- **Application features:** registration/login, child profiles, drawing analysis, confidence display, history, and admin management

## Repository structure

```text
MoodVision/
├── admin/                 # Administrative pages
├── assets/                # Database connection, CSS, and static assets
├── backend/               # Form handlers and application actions
├── ai-models/
│   ├── predict_bridge_yolo.py
│   ├── predict_bridge_torch.py
│   ├── predict_bridge_keras.py
│   └── <model folders>/   # Place model weights here (not included)
├── sections/              # Shared page sections
├── user/                  # User and child pages
├── moodvision.sql         # Database schema only; personal records removed
└── README.md
```

## Local setup (XAMPP)

1. Install XAMPP with Apache, PHP, and MariaDB/MySQL.
2. Copy the `MoodVision` folder into `xampp/htdocs/`.
3. Start Apache and MySQL from the XAMPP Control Panel.
4. Create a database named `moodvision`.
5. Import `moodvision.sql` using phpMyAdmin.
6. Open `assets/db.php` and update the database host, username, password, and database name for your local environment.
7. Install Python 3.10 or later.
8. Install the Python packages required by the model bridge you intend to run (see below).
9. Add the corresponding model checkpoint and `labels.json` file to the model directory, then configure the AI settings in the application's `site_settings` table.
10. Open `http://localhost/MoodVision/`.

## Python dependencies

Install only the dependencies for the inference backend you use.

**YOLO classification**
```bash
python -m pip install ultralytics pillow numpy
```

**PyTorch MobileNetV3**
```bash
python -m pip install torch torchvision pillow numpy
```

**TensorFlow / Keras**
```bash
python -m pip install tensorflow pillow numpy
```

The correct package versions may depend on your Python version, operating system, and whether you use CPU or CUDA.

## Model files are not included

The original archive contained large trained checkpoints. They are intentionally excluded from this GitHub-ready source package to avoid oversized Git objects and to keep model distribution separate from application code.

The application currently references these model families/paths in its source and database configuration:

- YOLO checkpoint under `ai-models/kido-datasets-model/`
- PyTorch checkpoint under `ai-models/old-dataset-model-2-classes/`
- Keras checkpoint under `ai-models/old-dataset-model-4-classes/`

Place the authorized checkpoint files and their matching `labels.json` files in the appropriate folders. Do not assume that checkpoints are interchangeable: each bridge expects a particular model architecture and compatible weights.

## Configuration notes

- Database connection settings are currently defined in `assets/db.php`. For deployment, move credentials to environment variables or a private configuration file that is not committed.
- The AI bridge and checkpoint are selected through the `ai_settings` record in `site_settings`.
- The application invokes Python from PHP. Ensure the Python executable is available to the web-server process and that `shell_exec` is enabled in the local PHP configuration.

## Privacy and security

- Never commit real user records, password hashes, child names, birth dates, email addresses, uploaded drawings, or private model/data assets.
- The SQL file in this repository is schema-only; it does not contain the original database records.
- Keep uploaded drawings and generated files outside public version control.
- Before public deployment, review upload validation, access control, file permissions, error handling, and the use of `shell_exec`.
- Use HTTPS and secure session/cookie settings in any deployed environment.
- Obtain appropriate consent and protect children's drawings and personal information.

## Research context

The project report describes experiments on children's drawings using EfficientNet-B0, MobileNetV3Large, ResNet50, and a YOLOv8 classification ensemble. Reported experimental metrics belong to the research evaluation and should not be interpreted as clinical validation or as guaranteed performance of every checkpoint included in a deployment.

## Credits

Add the names and contributions of the project team here, using the spelling approved by each contributor.

## License

No license has been added. Add a license only after confirming that the project code, datasets, assets, and model weights may be redistributed under its terms.
