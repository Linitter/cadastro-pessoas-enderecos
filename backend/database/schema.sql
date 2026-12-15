CREATE TABLE IF NOT EXISTS pessoas (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nome           VARCHAR(120) NOT NULL,
    cpf            CHAR(11) NOT NULL,
    rg             VARCHAR(20) NOT NULL,
    nome_genitora  VARCHAR(120) NOT NULL,
    email          VARCHAR(254) NULL,
    telefone       VARCHAR(16) NULL,
    data_nascimento DATE NULL,
    criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_pessoas_cpf UNIQUE (cpf),
    INDEX idx_pessoas_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS enderecos (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    pessoa_id   INT UNSIGNED NOT NULL,
    cep         CHAR(8) NOT NULL,
    logradouro  VARCHAR(120) NOT NULL,
    numero      VARCHAR(20) NOT NULL,
    complemento VARCHAR(80) NULL,
    bairro      VARCHAR(80) NOT NULL,
    cidade      VARCHAR(80) NOT NULL,
    uf          CHAR(2) NOT NULL,
    CONSTRAINT fk_enderecos_pessoa FOREIGN KEY (pessoa_id) REFERENCES pessoas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
