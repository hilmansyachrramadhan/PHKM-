import os
from pathlib import Path
from dotenv import load_dotenv
from sqlalchemy import create_engine
import pymysql

# Load .env from project root
ROOT_DIR = Path(__file__).resolve().parent.parent.parent
dotenv_path = ROOT_DIR / ".env"
load_dotenv(dotenv_path)

def get_db_config():
    return {
        "host": os.getenv("DB_HOST", "127.0.0.1"),
        "port": int(os.getenv("DB_PORT", "3306")),
        "database": os.getenv("DB_DATABASE", "db_dinas_digital"),
        "user": os.getenv("DB_USERNAME", "root"),
        "password": os.getenv("DB_PASSWORD", ""),
        "charset": "utf8mb4"
    }

def get_ext_db_config():
    return {
        "host": os.getenv("DB_EXT_HOST", os.getenv("DB_HOST", "127.0.0.1")),
        "port": int(os.getenv("DB_EXT_PORT", os.getenv("DB_PORT", "3306"))),
        "database": os.getenv("DB_EXT_DATABASE", "sikep_data"),
        "user": os.getenv("DB_EXT_USERNAME", os.getenv("DB_USERNAME", "root")),
        "password": os.getenv("DB_EXT_PASSWORD", os.getenv("DB_PASSWORD", "")),
        "charset": "utf8mb4"
    }

def get_ext_db_name():
    return get_ext_db_config()["database"]


def get_engine(use_ext=False):
    cfg = get_ext_db_config() if use_ext else get_db_config()
    pw = f":{cfg['password']}" if cfg['password'] else ""
    conn_url = f"mysql+pymysql://{cfg['user']}{pw}@{cfg['host']}:{cfg['port']}/{cfg['database']}?charset={cfg['charset']}"
    return create_engine(conn_url)

def get_connection(use_ext=False):
    cfg = get_ext_db_config() if use_ext else get_db_config()
    return pymysql.connect(
        host=cfg['host'],
        port=cfg['port'],
        user=cfg['user'],
        password=cfg['password'],
        database=cfg['database'],
        charset=cfg['charset'],
        cursorclass=pymysql.cursors.DictCursor,
        autocommit=True
    )
