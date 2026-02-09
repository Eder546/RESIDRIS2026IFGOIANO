# DRIS_ARROZ_RV2026 - Guia de Instalação e Uso
## 1. Estrutura do Sistema\n\nO DRIS_ARROZ_RV2026 foi completamente aprimoradocom as seguintes características:

### 1.1. Banco de Dados: BancoNORMASDRIS2026

Este banco de dados contém as 55 normas DRIS estabelecidas a partir de uma população de **arroz de sequeiro** de alta produtividade. As normas incluem:

- **Macronutrientes:** N, P, K, Ca, Mg, S
- **Micronutrientes:** B, Cu, Fe, Mn, Zn

Cada norma possui:
- **Relação:** (ex: N/P, K/Ca)
- **Média:** Valor médio da razão no grupo de referência
- **CV (%):** Coeficiente de Variação percentual
- **Desvio Padrão:** Calculado como (CV/100) × Média

### 1.2. Abas do Sistema

#### **Nova Análise**
Formulário para entrada de dados de teores foliares (macro e micronutrientes). O sistema calcula automaticamente os índices DRIS e apresenta gráficos de visualização.

#### **Metodologia**
Seção com blocos delimitados explicando:
- Fundamentação teórica do DRIS
- Cálculo das funções de sensibilidade
- Interpretação de índices e IEN

#### **Sobre o Sistema**
Informações sobre o objetivo, banco de dados utilizado e desenvolvimento.

## 2. Instalação

### Pré-requisitos
- PHP 7.4+
- MySQL/MariaDB
- Servidor web (Apache, Nginx, etc.)

### Passos

1. **Descompacte o arquivo** `SISTEMADRIS2026V2_FINAL.zip`

2. **Copie para o diretório web:**
   ```
   cp -r SISTEMADRIS2026V2 /var/www/html/
   ```

3. **Crie o banco de dados:**
   ```bash
   mysql -u root -p < sql/init.sql
   mysql -u root -p < sql/BancoNORMASDRIS2026.sql
   ```

4. **Configure a conexão** em `includes/db.php` (se necessário):
   - Altere `$host`, `$user`, `$pass` conforme seu ambiente

5. **Acesse via navegador:**
   ```
   http://localhost/SISTEMADRIS2026V2/
   ```

## 3. Metodologia DRIS Implementada

### 3.1. Critério de Beaufils

Para cada par de nutrientes (A/B), seleciona-se a razão que apresentar a **maior razão de variância** (S²_G1/S²_G2) entre o grupo de baixa e alta produtividade. Isso maximiza a discriminação entre plantas equilibradas e desequilibradas.

### 3.2. Cálculo da Função de Sensibilidade

Para cada relação selecionada:

$$f(A/B) = K \times \frac{(A/B)_{amostra} - (a/b)_{norma}}{(a/b)_{norma} \times DP}$$

Onde:
- $K$ = Constante de sensibilidade (comumente 10)
- $(A/B)_{amostra}$ = Razão encontrada na amostra
- $(a/b)_{norma}$ = Média da razão no grupo de referência
- $DP$ = Desvio padrão da razão

### 3.3. Índice DRIS

O índice DRIS de um nutriente é a **média das funções** em que ele participa:

$$\text{Índice}_{nutriente} = \frac{\sum f(A/B)}{n}$$

Onde $n$ é o número de funções que envolvem o nutriente.

### 3.4. IEN (Índice de Equilíbrio Nutricional)

$$IEN = \sum |\text{Índice}_{nutriente}|$$

Quanto **menor** o IEN, melhor o equilíbrio nutricional.

## 4. Interpretação dos Resultados

### Escala de Valores

| Índice DRIS | Interpretação |
| :--- | :--- |
| < -5 | Deficiência severa |
| -5 a 0 | Deficiência leve a moderada |
| 0 | Equilíbrio perfeito |
| 0 a 5 | Excesso leve a moderado |
| > 5 | Excesso severo |

### IEN e Equilíbrio Geral

| IEN | Status |
| :--- | :--- |
| < 20 | Bem equilibrado |
| 20 a 40 | Moderadamente desequilibrado |
| > 40 | Severamente desequilibrado |

### Ordem de Limitação

A ordem apresentada mostra a sequência de nutrientes, do mais deficiente (à esquerda) para o mais excessivo (à direita). Esta ordem guia as recomendações de adubação.

## 5. Estrutura de Arquivos

```
SISTEMADRIS2026V2/
├── index.php                    # Página principal com abas
├── view.php                     # Visualização de relatório detalhado
├── README.md                    # Documentação original
├── INSTALACAO_E_USO.md         # Este arquivo
├── css/
│   └── style.css               # Estilos com blocos delimitados
├── js/
│   └── (scripts adicionais)
├── includes/
│   ├── db.php                  # Conexão com banco de dados
│   └── functions.php           # Funções de cálculo DRIS
├── sql/
│   ├── init.sql                # Criação de tabelas
│   ├── data_import.sql         # Dados históricos (opcional)
│   └── BancoNORMASDRIS2026.sql # Normas DRIS (55 relações)
└── img/
    ├── logo.png
    └── favicon.png
```

## 6. Referências

- **Beaufils, E. R.** (1973). Diagnosis and Recommendation Integrated System (DRIS). Soil Science Society of America Proceedings.
- **Faquin, V.** (2002). Diagnose do Estado Nutricional das Plantas. Universidade Federal de Lavras.
- **Malavolta, E. et al.** (1997). Avaliação do Estado Nutricional das Plantas: Princípios e Aplicações.

---

**Versão:** 2026 Aprimorada
**Última atualização:** Janeiro de 2026
