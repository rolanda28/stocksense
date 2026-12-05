# Folder ml/ — komponen Machine Learning opsional (Python)

Aplikasi StockSense **berjalan penuh tanpa Python** memakai engine PHP (Ridge Regression).
Engine Python (Gradient Boosting, scikit-learn) bersifat tambahan untuk perbandingan model.

- `features.py`            — fitur teknikal (tanpa kebocoran data masa depan)
- `training/model.py`      — pelatihan model
- `evaluation/backtest.py` — backtest berbasis waktu (walk-forward)
- `predict.py`             — entry point yang dipanggil Laravel (stdin JSON -> stdout JSON)

## Setup (Windows)
```
python -m pip install -r ml\requirements.txt
```
Jika perintah Python di komputer Anda bukan `python` (misal `py`), set di `.env`:
```
STOCKSENSE_PYTHON=py
```
Jalankan dari Laravel:
```
php artisan stocksense:predict --engine=python
```
