-- Usuários do painel e auditoria de acesso/ações.
-- Datas em texto 'YYYY-MM-DD HH:MM:SS' no horário local (gravadas pelo PHP).

CREATE TABLE usuarios (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    nome             TEXT    NOT NULL,
    email            TEXT    NOT NULL UNIQUE,
    senha_hash       TEXT    NOT NULL,
    perfil           TEXT    NOT NULL DEFAULT 'admin' CHECK (perfil IN ('admin', 'leitura')),
    ativo            INTEGER NOT NULL DEFAULT 1,
    trocar_senha     INTEGER NOT NULL DEFAULT 0,
    falhas_login     INTEGER NOT NULL DEFAULT 0,
    bloqueado_ate    TEXT    NULL,
    ultimo_login_em  TEXT    NULL,
    criado_em        TEXT    NOT NULL
);

CREATE TABLE auditoria (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id  INTEGER NULL REFERENCES usuarios (id),
    email       TEXT    NULL,   -- e-mail informado (inclusive em tentativas sem usuário)
    acao        TEXT    NOT NULL,
    alvo        TEXT    NULL,
    detalhes    TEXT    NULL,   -- JSON, nunca senhas
    ip          TEXT    NULL,
    criado_em   TEXT    NOT NULL
);
CREATE INDEX idx_auditoria_criado ON auditoria (criado_em);
CREATE INDEX idx_auditoria_acao ON auditoria (acao);
