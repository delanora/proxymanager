-- Domínios negados que são ruído conhecido (telemetria do Windows, anúncios...): somem da tela de negados
-- e dos indicadores, mas continuam no log. Regra no formato do Squid: ".msn.com" (com subdomínios) ou "arc.msn.com".
CREATE TABLE ignorados (
    regra      TEXT PRIMARY KEY,
    motivo     TEXT NULL,
    criado_por TEXT NULL,
    criado_em  TEXT NOT NULL
);
