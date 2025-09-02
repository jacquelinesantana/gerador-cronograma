# 📅 Gerador de Cronograma Online Automático

Sistema completo para geração automática de cronogramas de cursos com interface web minimalista e backend PHP em arquitetura MVC.

## ✨ Características Principais

- **Frontend Responsivo**: HTML5, CSS3, JavaScript e Bootstrap 5
- **Backend Robusto**: PHP com arquitetura MVC
- **Banco de Dados**: MySQL com estrutura otimizada
- **Geração Automática**: Algoritmo inteligente de distribuição de aulas
- **Interface Intuitiva**: Design minimalista e user-friendly

## 🎯 Funcionalidades Implementadas

### ✅ Gerenciamento de Turmas
- Criação de turmas com informações completas
- Instrutor, instituição e logo personalizáveis
- Configuração de horários e datas

### ✅ Configuração de Cursos
- **3 modalidades**: 3h, 4h ou 8h por dia
- **Horários flexíveis**: Início e fim configuráveis
- **Pausas inteligentes**: Intervalos automáticos e almoço obrigatório (8h)

### ✅ Entrada de Dados Simplificada
**Formato CSV simplificado:**
```csv
nome_aula, duracao_minutos, dia_semana, horario_inicio, sequencia
Matemática Básica,90,quarta,09:00,1
História do Brasil,60,,,2
Matemática Avançada,90,quarta,10:30,1
Geografia,45,,,3
```

### ✅ Regras de Negócio Avançadas

1. **Aulas com Dia Fixo**: Aulas que devem ser sempre no mesmo dia da semana
2. **Horário Específico**: Aulas com horário de início obrigatório
3. **Sequências**: Aulas que devem ser dadas em sequência no mesmo dia
4. **Pausas Automáticas**: Sistema adiciona intervalos para completar carga horária
5. **Almoço Obrigatório**: Para cursos de 8h (12:00-13:00)

### ✅ Geração Inteligente
- **Priorização**: Aulas com restrições são alocadas primeiro
- **Otimização**: Distribuição equilibrada respeitando disponibilidade
- **Flexibilidade**: Completamento automático com pausas quando necessário

### ✅ Saída e Relatórios
- Cronograma visual em tabela responsiva
- Exportação para PDF (em desenvolvimento)
- Impressão otimizada
- Salvamento no banco de dados

## 📁 Estrutura do Projeto

```
cronograma-system/
├── 📄 index.php                    # Ponto de entrada principal
├── 📄 install.php                  # Script de instalação
├── 📄 install.sql                  # Schema do banco de dados
├── 📄 .htaccess                    # Configurações Apache
├── 📄 README.md                    # Esta documentação
│
├── 📁 config/                      # Configurações
│   ├── database.php                # Configuração do banco
│   └── config.php                  # Configurações gerais
│
├── 📁 controllers/                 # Controllers (MVC)
│   └── CronogramaController.php    # Controller principal
│
├── 📁 models/                      # Models (MVC)
│   ├── Turma.php                   # Model de Turma
│   ├── Aula.php                    # Model de Aula
│   └── Cronograma.php              # Model de Cronograma
│
├── 📁 views/                       # Views (MVC)
│   └── index.html                  # Interface principal
│
├── 📁 js/                          # JavaScript
│   └── cronograma.js               # Scripts da aplicação
│
├── 📁 css/                         # Estilos personalizados
│   └── style.css                   # CSS adicional
│
├── 📁 temp/                        # Arquivos temporários
├── 📁 uploads/                     # Uploads de usuário
├── 📁 exports/                     # Arquivos gerados
├── 📁 logs/                        # Logs do sistema
└── 📁 backups/                     # Backups automáticos
```

## 🚀 Instalação

### Pré-requisitos
- **PHP 7.4+**
- **MySQL 5.7+**
- **Servidor Web** (Apache/Nginx)
- **Extensões PHP**: PDO, PDO_MySQL, JSON

### Passo a Passo

1. **Clone/Download** do projeto para seu servidor web
2. **Acesse** `http://seudominio.com/install.php`
3. **Siga** as 3 etapas de instalação:
   - ✅ Verificação de requisitos
   - ⚙️ Configuração do banco
   - 🎯 Configurações finais

### Configuração Manual (Alternativa)

1. **Criar banco de dados**:
   ```sql
   mysql -u root -p < install.sql
   ```

2. **Configurar** `config/database.php`:
   ```php
   private $host = 'localhost';
   private $dbname = 'cronograma_db';
   private $username = 'seu_usuario';
   private $password = 'sua_senha';
   ```

## 📖 Como Usar

### 1. Criação de Turma
- Acesse o sistema
- Preencha dados da turma (nome, instrutor, instituição)
- Defina duração do curso (3h, 4h ou 8h)
- Configure horários de funcionamento

### 2. Entrada de Aulas (CSV)
**Formato das colunas:**
- `nome_aula`: Nome da disciplina/módulo
- `duracao_minutos`: Duração em minutos
- `dia_semana`: segunda, terça, quarta, quinta, sexta, sábado, domingo (opcional)
- `horario_inicio`: HH:MM (opcional)
- `sequencia`: Número para agrupar aulas no mesmo dia (opcional)

**Exemplos de uso:**

```csv
# Aula normal sem restrições
Introdução ao PHP,120,,,

# Aula com dia fixo
Matemática,90,quarta,,

# Aula com dia e horário fixo
Laboratório,180,sexta,14:00,

# Aulas em sequência (mesmo dia)
JavaScript Básico,90,,,1
JavaScript DOM,60,,,1
JavaScript Avançado,90,,,1
```

### 3. Geração do Cronograma
- Clique em "Gerar Cronograma"
- O sistema processará as regras automaticamente
- Visualize o resultado em formato de tabela

### 4. Gerenciamento
- Salve no sistema para consulta posterior
- Imprima ou exporte para PDF
- Edite e regere conforme necessário

## 🔧 Regras do Algoritmo

### Ordem de Prioridade:
1. **Aulas com dia e horário fixo** (mais restritiva)
2. **Aulas com apenas dia fixo**
3. **Sequências de aulas** (agrupadas)
4. **Aulas normais** (flexíveis)

### Distribuição Automática:
- Respeita horários de funcionamento
- Insere pausas obrigatórias (almoço para 8h)
- Completa carga horária com intervalos
- Evita sobreposições e conflitos

### Cálculos:
```
Minutos disponíveis = (Hora fim - Hora início) - Almoço(se 8h)
Minutos necessários = Soma das durações das aulas
Pausas necessárias = (Minutos disponíveis - Minutos necessários) / Tempo pausa
```

## 🛠️ Personalização

### Modificar Regras de Negócio
Edite `controllers/CronogramaController.php` no método `gerarCronogramaAutomatico()`

### Adicionar Campos
1. Modifique o schema SQL em `install.sql`
2. Atualize os Models em `models/`
3. Ajuste a interface em `views/index.html`

### Customizar Interface
- Modifique `views/index.html` para layout
- Edite `css/style.css` para estilos
- Ajuste `js/cronograma.js` para comportamentos

## 📊 Banco de Dados

### Tabelas Principais:
- `turmas`: Informações das turmas
- `aulas`: Conteúdo das disciplinas
- `cronograma_items`: Itens do cronograma gerado
- `configuracoes`: Settings do sistema

### Views Úteis:
- `v_resumo_turmas`: Estatísticas das turmas
- `v_cronograma_detalhado`: Cronograma completo
- `v_aproveitamento_turmas`: Análise de aproveitamento

### Procedures:
- `sp_limpar_cronograma()`: Limpa cronograma de turma
- `sp_estatisticas_turma()`: Gera estatísticas detalhadas

## 🔐 Segurança

- ✅ **Proteção contra SQL Injection** (PDO prepared statements)
- ✅ **Sanitização de dados** de entrada
- ✅ **Headers de segurança** (.htaccess)
- ✅ **Validação** client-side e server-side
- ✅ **Logs de erro** e auditoria

## 🐛 Troubleshooting

### Problemas Comuns:

**Erro de conexão com banco:**
- Verifique credenciais em `config/database.php`
- Confirme se MySQL está rodando
- Teste conexão manualmente

**Cronograma vazio:**
- Verifique formato do CSV
- Confirme se dates de início/fim estão corretas
- Verifique se há aulas suficientes para o período

**Interface não carrega:**
- Confirme se Bootstrap/FontAwesome estão acessíveis
- Verifique console do navegador para erros JS
- Teste em modo debug

## 📈 Melhorias Futuras

### Em Desenvolvimento:
- [ ] Sistema de autenticação/usuários
- [ ] API REST completa
- [ ] Exportação PDF nativa
- [ ] Interface mobile dedicada
- [ ] Importação de planilhas Excel
- [ ] Templates de cronograma
- [ ] Notificações automáticas
- [ ] Dashboard estatístico
- [ ] Multi-idioma
- [ ] Integração com calendários (Google/Outlook)

### Ideias Avançadas:
- [ ] IA para otimização automática
- [ ] Aplicativo mobile nativo
- [ ] Integração com LMS
- [ ] Sistema de relatórios avançados
- [ ] Backup automático na nuvem

## 📞 Suporte

Para dúvidas, sugestões ou problemas:
- 📧 **Email**: suporte@cronograma.com
- 💬 **GitHub Issues**: Para bugs e features
- 📖 **Wiki**: Documentação detalhada
- 🎥 **Tutoriais**: Videos no YouTube

## 📝 Licença

Este projeto está licenciado sob a **MIT License** - veja o arquivo [LICENSE](LICENSE) para detalhes.

---

**Desenvolvido com ❤️ para automatizar a criação de cronogramas acadêmicos**

*Última atualização: Agosto 2025*