# config.py
from pathlib import Path

# Detecta la raíz del proyecto automáticamente (por ejemplo buscando "pyproject.toml")
def find_project_root(start_path: Path, marker_file: str = "pyproject.toml") -> Path:
    current = start_path.resolve()
    while not (current / marker_file).exists() and current != current.parent:
        current = current.parent
    return current

# Establece BASE_DIR en la raíz del proyecto
BASE_DIR = find_project_root(Path(__file__))

# Definición de rutas
DATA_DIR = BASE_DIR / "datos"
HFSQL_DATA_DIR = DATA_DIR / "FrutalRespaldo"


# 🔥 Crear directorios automáticamente
for path in [
    DATA_DIR,
    HFSQL_DATA_DIR
             ]:
    path.mkdir(parents=True, exist_ok=True)

# Tablas = Todos los de ADM junto con Empleados
# ADM_INGRESOSEGRESOS
# Sucursales tabla
# Empleados tabla 