-- Listas do Squid gerenciadas pelo painel (o banco é a fonte; os .txt em /etc/squid são gerados).

CREATE TABLE grupos (
    id     INTEGER PRIMARY KEY AUTOINCREMENT,
    nome   TEXT    NOT NULL UNIQUE,
    ordem  INTEGER NOT NULL DEFAULT 0
);

-- Regra no formato do Squid: ".exemplo.com.br" (com subdomínios) ou "exemplo.com.br" (só o endereço)
CREATE TABLE dominios (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    regra          TEXT    NOT NULL UNIQUE,
    grupo_id       INTEGER NOT NULL REFERENCES grupos (id),
    observacao     TEXT    NULL,
    ativo          INTEGER NOT NULL DEFAULT 1,
    criado_por     TEXT    NULL,
    criado_em      TEXT    NOT NULL,
    atualizado_por TEXT    NULL,
    atualizado_em  TEXT    NOT NULL
);
CREATE INDEX idx_dominios_grupo ON dominios (grupo_id);

-- Redes de origem autorizadas a usar o proxy (filtrados.txt)
CREATE TABLE redes (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    cidr           TEXT    NOT NULL UNIQUE,
    descricao      TEXT    NULL,
    ativo          INTEGER NOT NULL DEFAULT 1,
    criado_por     TEXT    NULL,
    criado_em      TEXT    NOT NULL,
    atualizado_por TEXT    NULL,
    atualizado_em  TEXT    NOT NULL
);

-- Cada edição feita no painel (antes de aplicar)
CREATE TABLE alteracoes (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    lista      TEXT    NOT NULL CHECK (lista IN ('liberados', 'filtrados')),
    acao       TEXT    NOT NULL,
    valor      TEXT    NOT NULL,
    detalhes   TEXT    NULL,
    usuario    TEXT    NULL,
    criado_em  TEXT    NOT NULL
);
CREATE INDEX idx_alteracoes_criado ON alteracoes (criado_em);

-- Cada aplicação no Squid, com o conteúdo exato enviado (permite restaurar)
CREATE TABLE aplicacoes (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    lista         TEXT    NOT NULL CHECK (lista IN ('liberados', 'filtrados')),
    pedido        TEXT    NOT NULL UNIQUE,
    conteudo      TEXT    NOT NULL,
    entradas      INTEGER NOT NULL,
    adicionados   TEXT    NOT NULL,  -- JSON
    removidos     TEXT    NOT NULL,  -- JSON
    mensagem      TEXT    NULL,
    status        TEXT    NOT NULL DEFAULT 'pendente' CHECK (status IN ('pendente', 'ok', 'erro')),
    resultado     TEXT    NULL,
    commit_squid  TEXT    NULL,
    usuario       TEXT    NULL,
    criado_em     TEXT    NOT NULL,
    concluido_em  TEXT    NULL
);
CREATE INDEX idx_aplicacoes_lista ON aplicacoes (lista, id);
