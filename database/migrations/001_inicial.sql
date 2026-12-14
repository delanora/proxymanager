-- Estrutura inicial: controle de tentativas de login (usado a partir da Fase 1).
CREATE TABLE rate_limits (
    chave    TEXT PRIMARY KEY,
    hits     INTEGER NOT NULL,
    reset_at INTEGER NOT NULL
);
