# ResiDRIS - Sistema de Diagnose e Recomendação para Arroz

O **ResiDRIS** é um sistema integrado desenvolvido para facilitar a diagnose foliar e recomendação nutricional para a cultura do arroz, baseado na metodologia DRIS (Diagnosis and Recommendation Integrated System). O projeto foi desenvolvido com foco no **Instituto Federal Goiano - Campus Rio Verde**.

## 🚀 Funcionalidades

- **Cálculo DRIS Instantâneo**: Processamento de teores de Macronutrientes (N, P, K, Ca, Mg, S) e Micronutrientes (B, Cu, Fe, Mn, Zn).
- **Ordem de Limitação Nutricional**: Identificação automática dos nutrientes mais deficientes e excessivos.
- **Gráficos Dinâmicos**: Visualização do equilíbrio nutricional através de gráficos interativos (Chart.js).
- **Histórico e Busca**: Armazenamento e filtragem de análises por propriedade, produtor ou data.
- **Comparativo de Evolução**: Ferramenta para comparar duas análises da mesma propriedade ao longo do tempo.
- **Gestão de Usuários**: Sistema de autenticação com níveis de acesso (Admin/Usuário).

## 🛠️ Tecnologias Utilizadas

- **Linguagem**: PHP 7.4+ / 8.x
- **Banco de Dados**: MySQL / MariaDB
- **Frontend**: HTML5, CSS3 (Design Responsivo), JavaScript
- **Gráficos**: [Chart.js](https://www.chartjs.org/)
- **Fontes**: Inter (Google Fonts)

## 📦 Como Instalar

1. **Clonar o Repositório**:
   ```bash
   git clone https://github.com/seu-usuario/residris.git
   ```

2. **Configurar o Servidor Web**:
   - Mova a pasta do projeto para o diretório do seu servidor (ex: `htdocs` no XAMPP).

3. **Configurar o Banco de Dados**:
   - Crie um banco de dados MySQL (ex: `residris_db`).
   - Importe o arquivo de estrutura localizado em `sql/setup_completo.sql`.
   - Renomeie o arquivo `includes/db.php.example` para `includes/db.php`.
   - Edite o `includes/db.php` com as suas credenciais locais.

4. **Acessar**:
   - Acesse via navegador: `http://localhost/residris/`

## 🔒 Segurança

Este repositório utiliza um arquivo `.gitignore` para garantir que credenciais de banco de dados e arquivos de configuração local não sejam expostos. **Nunca envie seu arquivo `includes/db.php` real para o GitHub.**

## 📄 Licença

Este projeto está sob a licença [MIT](LICENSE).

---
*Desenvolvido para o Instituto Federal Goiano - Campus Rio Verde.*
