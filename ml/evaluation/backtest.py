"""Backtest berbasis waktu (tanpa data leakage).

Data latih : titik asal i dengan i + h <= test_start - 1 (target sudah diketahui sebelum uji).
Data uji   : titik asal i >= test_start (n - test_days) dengan i + h <= n - 1.
"""
from features import WARMUP, features_at
from training.model import fit_model


def build_dataset(c, feats, start, stop, h):
    X, y = [], []
    for i in range(start, stop + 1):
        X.append(feats[i])
        y.append(c[i + h] / c[i] - 1)
    return X, y


def walk_forward(c, d, feats, h, test_days):
    n = len(c)
    test_start = n - test_days
    X, y = build_dataset(c, feats, WARMUP, test_start - 1 - h, h)
    if len(X) < 30:
        return []
    model = fit_model(X, y)
    out = []
    for i in range(max(test_start, WARMUP), n - h):
        ret = float(model.predict([feats[i]])[0])
        ret = max(-0.25, min(0.25, ret))
        out.append({
            "evaluation_date": d[i + h],
            "base_price": c[i],
            "predicted_price": c[i] * (1 + ret),
            "actual_price": c[i + h],
            "baseline_price": c[i],
            "baseline_up": (c[i] / c[i - 5] - 1) > 0,
        })
    return out
