"""Fitur teknikal. Fitur pada indeks i hanya memakai data indeks <= i (tanpa kebocoran)."""
import math

WARMUP = 20


def rsi(c, i, n=14):
    gain = 0.0
    loss = 0.0
    for k in range(i - n + 1, i + 1):
        d = c[k] - c[k - 1]
        if d > 0:
            gain += d
        else:
            loss -= d
    if gain == 0 and loss == 0:
        return 50.0
    if loss == 0:
        return 100.0
    return 100 - 100 / (1 + gain / loss)


def features_at(c, i):
    if i < WARMUP or i >= len(c):
        return None
    rets = [c[k] / c[k - 1] - 1 for k in range(i - 9, i + 1)]
    mean = sum(rets) / 10
    vol = math.sqrt(sum((r - mean) ** 2 for r in rets) / 10)
    sma5 = sum(c[i - 4:i + 1]) / 5
    sma20 = sum(c[i - 19:i + 1]) / 20
    return [
        c[i] / c[i - 1] - 1,
        c[i] / c[i - 5] - 1,
        c[i] / c[i - 10] - 1,
        c[i] / sma5 - 1,
        c[i] / sma20 - 1,
        rsi(c, i) / 100 - 0.5,
        vol,
    ]
