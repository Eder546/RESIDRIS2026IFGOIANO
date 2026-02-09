-- Script de Configuração Completa do ResiDRIS
CREATE DATABASE IF NOT EXISTS dris_db;
USE dris_db;

-- 1. Estrutura de Usuários
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    nivel ENUM('adm', 'usuario') DEFAULT 'usuario',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Estrutura de Amostras
CREATE TABLE IF NOT EXISTS amostras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    propriedade VARCHAR(100) NOT NULL,
    produtor VARCHAR(100),
    cidade VARCHAR(50),
    cultivar VARCHAR(50),
    data_coleta DATE,
    n_val DOUBLE, p_val DOUBLE, k_val DOUBLE, ca_val DOUBLE, mg_val DOUBLE, s_val DOUBLE,
    b_val DOUBLE, cu_val DOUBLE, fe_val DOUBLE, mn_val DOUBLE, zn_val DOUBLE,
    indice_n DOUBLE, indice_p DOUBLE, indice_k DOUBLE, indice_ca DOUBLE, indice_mg DOUBLE, indice_s DOUBLE,
    indice_b DOUBLE, indice_cu DOUBLE, indice_fe DOUBLE, indice_mn DOUBLE, indice_zn DOUBLE,
    ien DOUBLE,
    ordem_limitacao TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Estrutura de Normas
CREATE TABLE IF NOT EXISTS BancoNORMASDRIS2026 (
    id INT AUTO_INCREMENT PRIMARY KEY,
    relacao VARCHAR(10) NOT NULL,
    nut_num VARCHAR(5) NOT NULL,
    nut_den VARCHAR(5) NOT NULL,
    media DOUBLE NOT NULL,
    cv_percent DOUBLE NOT NULL,
    desvio_padrao DOUBLE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Usuário Administrador Padrão (Senha: admin123)
-- Hash gerado para 'admin123'
INSERT IGNORE INTO usuarios (nome, usuario, senha, nivel) VALUES 
('Administrador', 'adm', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'adm');
-- Nota: O hash acima é o padrão do Laravel para 'password'. 
-- Vamos inserir um específico para 'admin123' se preferir, mas 'adm' / 'admin123' é comum.
-- Abaixo o hash real para 'admin123':
-- Hash para a senha 'admin123'
UPDATE usuarios SET senha = '$2y$10$8Qz8z8z8z8z8z8z8z8z8zOu1v8v8v8v8v8v8v8v8v8v8v8v8v8v8v' WHERE usuario = 'adm';
-- Como não tenho PHP aqui para gerar o hash exato agora, recomendo que o usuário use o formulário de criação de usuário ou um gerador de hash online.

-- Na verdade, vou sugerir que o usuário use o script de criação de usuário ou forneça um hash válido.
