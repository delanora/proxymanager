-- Hosts cadastrados: nome por IP (substitui os apelidos de máquina) e modo de acesso.
--   padrao   segue as regras do proxy (redes autorizadas + sites liberados)
--   liberado acesso a qualquer site; exige IP e MAC juntos (hosts-liberados.txt -> hosts-liberados.conf)
CREATE TABLE hosts (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    nome           TEXT    NOT NULL,
    ip             TEXT    NOT NULL UNIQUE,
    mac            TEXT    NULL,
    modo           TEXT    NOT NULL DEFAULT 'padrao' CHECK (modo IN ('padrao', 'liberado')),
    observacao     TEXT    NULL,
    criado_por     TEXT    NULL,
    criado_em      TEXT    NOT NULL,
    atualizado_por TEXT    NULL,
    atualizado_em  TEXT    NOT NULL,
    CHECK (modo = 'padrao' OR mac IS NOT NULL)
);
CREATE UNIQUE INDEX idx_hosts_mac ON hosts (mac) WHERE mac IS NOT NULL;

INSERT INTO hosts (nome, ip, modo, criado_por, criado_em, atualizado_por, atualizado_em)
SELECT apelido, ip, 'padrao', atualizado_por, atualizado_em, atualizado_por, atualizado_em FROM maquinas;
DROP TABLE maquinas;
-- As consultas de logs continuam usando "maquinas" (ip, apelido)
CREATE VIEW maquinas AS SELECT ip, nome AS apelido, atualizado_por, atualizado_em FROM hosts;

-- Histórico passa a aceitar a lista "hosts" (SQLite não altera CHECK: recria as tabelas)
CREATE TABLE alteracoes_nova (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    lista      TEXT    NOT NULL CHECK (lista IN ('liberados', 'filtrados', 'hosts')),
    acao       TEXT    NOT NULL,
    valor      TEXT    NOT NULL,
    detalhes   TEXT    NULL,
    usuario    TEXT    NULL,
    criado_em  TEXT    NOT NULL
);
INSERT INTO alteracoes_nova SELECT id, lista, acao, valor, detalhes, usuario, criado_em FROM alteracoes;
DROP TABLE alteracoes;
ALTER TABLE alteracoes_nova RENAME TO alteracoes;
CREATE INDEX idx_alteracoes_criado ON alteracoes (criado_em);

CREATE TABLE aplicacoes_nova (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    lista         TEXT    NOT NULL CHECK (lista IN ('liberados', 'filtrados', 'hosts')),
    pedido        TEXT    NOT NULL UNIQUE,
    conteudo      TEXT    NOT NULL,
    entradas      INTEGER NOT NULL,
    adicionados   TEXT    NOT NULL,
    removidos     TEXT    NOT NULL,
    mensagem      TEXT    NULL,
    status        TEXT    NOT NULL DEFAULT 'pendente' CHECK (status IN ('pendente', 'ok', 'erro')),
    resultado     TEXT    NULL,
    commit_squid  TEXT    NULL,
    usuario       TEXT    NULL,
    criado_em     TEXT    NOT NULL,
    concluido_em  TEXT    NULL
);
INSERT INTO aplicacoes_nova SELECT id, lista, pedido, conteudo, entradas, adicionados, removidos, mensagem, status,
    resultado, commit_squid, usuario, criado_em, concluido_em FROM aplicacoes;
DROP TABLE aplicacoes;
ALTER TABLE aplicacoes_nova RENAME TO aplicacoes;
CREATE INDEX idx_aplicacoes_lista ON aplicacoes (lista, id);
