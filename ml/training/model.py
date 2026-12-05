"""Pelatihan model. Dipanggil oleh predict.py dan dapat dipakai langsung untuk eksperimen."""
from sklearn.ensemble import GradientBoostingRegressor


def fit_model(X, y):
    model = GradientBoostingRegressor(
        n_estimators=150,
        max_depth=2,
        learning_rate=0.05,
        subsample=0.8,
        random_state=42,
    )
    model.fit(X, y)
    return model
