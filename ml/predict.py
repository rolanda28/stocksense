#!/usr/bin/env python
"""Entry point engine Python untuk StockSense.

Membaca JSON dari stdin:
  {"series": [{"date","open","high","low","close","volume"}...], "horizons": [3,5,7], "test_days": 60}
Menulis JSON ke stdout:
  {"training_period": "...", "horizons": {"5": {"predicted_return": 0.01, "evaluations": [...]}}}
"""
import json
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

from features import WARMUP, features_at  # noqa: E402
from training.model import fit_model  # noqa: E402
from evaluation.backtest import build_dataset, walk_forward  # noqa: E402


def run(payload):
    series = payload["series"]
    horizons = [int(h) for h in payload["horizons"]]
    test_days = int(payload["test_days"])

    c = [float(r["close"]) for r in series]
    d = [str(r["date"]) for r in series]
    n = len(c)
    if n < WARMUP + 50:
        raise ValueError("Data historis terlalu sedikit")

    feats = {i: features_at(c, i) for i in range(WARMUP, n)}
    result = {"training_period": f"{d[WARMUP]} s.d. {d[n - 1]}", "horizons": {}}

    for h in horizons:
        X, y = build_dataset(c, feats, WARMUP, n - 1 - h, h)
        if len(X) < 30:
            continue
        live = fit_model(X, y)
        ret = float(live.predict([feats[n - 1]])[0])
        ret = max(-0.25, min(0.25, ret))
        result["horizons"][str(h)] = {
            "predicted_return": ret,
            "evaluations": walk_forward(c, d, feats, h, test_days),
        }
    return result


if __name__ == "__main__":
    try:
        payload = json.load(sys.stdin)
        json.dump(run(payload), sys.stdout)
    except Exception as exc:  # noqa: BLE001
        print(f"{type(exc).__name__}: {exc}", file=sys.stderr)
        sys.exit(1)
