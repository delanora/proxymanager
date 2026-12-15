-- Perfil 'gerente': cadastra sites, hosts e ruído e aplica essas listas; não vê auditoria,
-- não cadastra usuários e não altera redes autorizadas. SQLite não altera CHECK: recria a tabela
-- pm:sem-fk  (auditoria.usuario_id referencia usuarios; o Migrator confere as referências antes do commit)
CREATE TABLE usuarios_nova (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    nome             TEXT    NOT NULL,
    email            TEXT    NOT NULL UNIQUE,
    senha_hash       TEXT    NOT NULL,
    perfil           TEXT    NOT NULL DEFAULT 'admin' CHECK (perfil IN ('admin', 'gerente', 'leitura')),
    ativo            INTEGER NOT NULL DEFAULT 1,
    trocar_senha     INTEGER NOT NULL DEFAULT 0,
    falhas_login     INTEGER NOT NULL DEFAULT 0,
    bloqueado_ate    TEXT    NULL,
    ultimo_login_em  TEXT    NULL,
    criado_em        TEXT    NOT NULL
);
INSERT INTO usuarios_nova (id, nome, email, senha_hash, perfil, ativo, trocar_senha, falhas_login, bloqueado_ate, ultimo_login_em, criado_em)
SELECT id, nome, email, senha_hash, perfil, ativo, trocar_senha, falhas_login, bloqueado_ate, ultimo_login_em, criado_em FROM usuarios;
DROP TABLE usuarios;
ALTER TABLE usuarios_nova RENAME TO usuarios;
