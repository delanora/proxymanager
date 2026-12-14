-- Logs de acesso do Squid importados do access.log.
-- Datas em epoch (segundos). "acessos" guarda o detalhe (retenção curta); "acessos_hora" o resumo por hora (retenção longa).

CREATE TABLE acessos (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    data        INTEGER NOT NULL,
    ip          TEXT    NOT NULL,
    dominio     TEXT    NOT NULL,
    metodo      TEXT    NOT NULL,
    resultado   TEXT    NOT NULL,   -- TCP_TUNNEL, TCP_DENIED, TCP_MISS...
    status      INTEGER NOT NULL,
    negado      INTEGER NOT NULL,
    bytes       INTEGER NOT NULL,
    duracao_ms  INTEGER NOT NULL,
    url         TEXT    NOT NULL    -- truncada
);
CREATE INDEX idx_acessos_data ON acessos (data);
CREATE INDEX idx_acessos_ip_data ON acessos (ip, data);
CREATE INDEX idx_acessos_dominio_data ON acessos (dominio, data);

CREATE TABLE acessos_hora (
    hora        INTEGER NOT NULL,   -- início da hora (epoch)
    ip          TEXT    NOT NULL,
    dominio     TEXT    NOT NULL,
    negado      INTEGER NOT NULL,
    requisicoes INTEGER NOT NULL,
    bytes       INTEGER NOT NULL,
    ultimo      INTEGER NOT NULL,   -- último acesso dentro da hora
    PRIMARY KEY (hora, ip, dominio, negado)
) WITHOUT ROWID;
CREATE INDEX idx_hora_ip ON acessos_hora (ip, hora);
CREATE INDEX idx_hora_dominio ON acessos_hora (dominio, hora);

-- Nome amigável por IP (só se sustenta se o IP for fixo ou reservado no DHCP)
CREATE TABLE maquinas (
    ip            TEXT PRIMARY KEY,
    apelido       TEXT NOT NULL,
    atualizado_por TEXT NULL,
    atualizado_em TEXT NOT NULL
);

-- Onde o importador parou em cada arquivo
CREATE TABLE importacao (
    arquivo       TEXT PRIMARY KEY,
    inode         INTEGER NOT NULL,
    posicao       INTEGER NOT NULL,
    assinatura    TEXT    NOT NULL DEFAULT '',  -- hash da primeira linha: detecta arquivo truncado e reescrito
    linhas        INTEGER NOT NULL DEFAULT 0,
    executado_em  INTEGER NOT NULL
);
