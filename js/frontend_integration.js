// js/cronograma.js - JavaScript para integração com backend PHP

class CronogramaManager {
    constructor() {
        this.initializeEventListeners();
        this.setupDateDefaults();
    }

    initializeEventListeners() {
        // Seleção da duração do curso
        document.querySelectorAll('.duration-buttons .btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.selectDuration(e));
        });

        // Submit do formulário
        const form = document.getElementById('cronograma-form');
        if (form) {
            form.addEventListener('submit', (e) => this.handleFormSubmit(e));
        }

        // Botões de ação do cronograma
        document.addEventListener('click', (e) => {
            if (e.target.closest('#btn-salvar-cronograma')) {
                this.salvarCronograma();
            } else if (e.target.closest('#btn-baixar-pdf')) {
                this.baixarPDF();
            } else if (e.target.closest('#btn-imprimir')) {
                this.imprimirCronograma();
            }
        });
    }

    setupDateDefaults() {
        // Auto-definir data de início como hoje
        const dataInicio = document.getElementById('data_inicio');
        if (dataInicio) {
            dataInicio.valueAsDate = new Date();
        }

        // Auto-definir data fim como 30 dias após o início
        const dataFim = document.getElementById('data_fim');
        if (dataFim) {
            const futureDate = new Date();
            futureDate.setDate(futureDate.getDate() + 30);
            dataFim.valueAsDate = futureDate;
        }
    }

    selectDuration(event) {
        // Remove active de todos
        document.querySelectorAll('.duration-buttons .btn').forEach(btn => {
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-success');
        });
        
        // Adiciona active no clicado
        event.target.classList.remove('btn-outline-success');
        event.target.classList.add('btn-success');
        
        // Define o valor
        document.getElementById('duracao_curso').value = event.target.dataset.duration;
    }

    async handleFormSubmit(event) {
        event.preventDefault();
        
        // Validações
        if (!this.validateForm()) {
            return;
        }

        // Mostrar loading
        this.showLoading();

        try {
            // Preparar dados
            const formData = new FormData();
            const formFields = [
                'nome_turma', 'instrutor', 'instituicao', 'logo_instituicao',
                'duracao_curso', 'horario_inicio', 'horario_fim', 
                'data_inicio', 'data_fim', 'max_pausas', 'tempo_pausa', 'conteudo_csv'
            ];

            formFields.forEach(field => {
                const element = document.getElementById(field);
                if (element) {
                    formData.append(field, element.value);
                }
            });

            formData.append('action', 'gerar');

            // Fazer requisição
            const response = await fetch('index.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                this.displayCronograma(result);
            } else {
                this.showError(result.error || 'Erro ao gerar cronograma');
            }

        } catch (error) {
            console.error('Erro:', error);
            this.showError('Erro de conexão. Tente novamente.');
        }
    }

    validateForm() {
        // Validar duração do curso
        if (!document.getElementById('duracao_curso').value) {
            this.showError('Por favor, selecione a duração do curso.');
            return false;
        }

        // Validar CSV
        const csvContent = document.getElementById('conteudo_csv').value.trim();
        if (!csvContent) {
            this.showError('Por favor, insira o conteúdo das aulas em formato CSV.');
            return false;
        }

        // Validar formato básico do CSV
        const lines = csvContent.split('\n').filter(line => line.trim());
        if (lines.length === 0) {
            this.showError('O CSV deve conter pelo menos uma aula.');
            return false;
        }

        // Validar cada linha do CSV
        for (let i = 0; i < lines.length; i++) {
            const campos = this.parseCSVLine(lines[i]);
            if (campos.length < 2) {
                this.showError(`Linha ${i + 1} do CSV inválida. Mínimo: nome_aula, duracao_minutos`);
                return false;
            }
            
            if (isNaN(parseInt(campos[1]))) {
                this.showError(`Linha ${i + 1} do CSV: duração deve ser um número válido.`);
                return false;
            }
        }

        return true;
    }

    parseCSVLine(line) {
        const result = [];
        let current = '';
        let inQuotes = false;
        
        for (let i = 0; i < line.length; i++) {
            const char = line[i];
            
            if (char === '"') {
                inQuotes = !inQuotes;
            } else if (char === ',' && !inQuotes) {
                result.push(current.trim());
                current = '';
            } else {
                current += char;
            }
        }
        
        result.push(current.trim());
        return result;
    }

    showLoading() {
        const resultDiv = document.getElementById('cronograma-result');
        resultDiv.style.display = 'block';
        resultDiv.innerHTML = `
            <div class="loading">
                <div class="spinner-border text-success" role="status">
                    <span class="visually-hidden">Carregando...</span>
                </div>
                <p class="mt-3">Gerando cronograma automaticamente...</p>
                <small class="text-muted">Processando regras de negócio e distribuindo aulas...</small>
            </div>
        `;
    }

    displayCronograma(result) {
        const resultDiv = document.getElementById('cronograma-result');
        const { cronograma, dados_turma, turma_id } = result;

        let html = `
            <div class="cronograma-header text-center mb-4">
                <h3><i class="fas fa-graduation-cap text-success"></i> Cronograma Gerado com Sucesso!</h3>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong>Turma:</strong> ${dados_turma.nome}
                    </div>
                    <div class="col-md-4">
                        <strong>Instrutor:</strong> ${dados_turma.instrutor || 'Não informado'}
                    </div>
                    <div class="col-md-4">
                        <strong>Duração:</strong> ${dados_turma.duracao_curso}h por dia
                    </div>
                </div>
            </div>
        `;

        // Verificar se há cronograma para exibir
        if (Object.keys(cronograma).length === 0) {
            html += `
                <div class="alert alert-warning text-center">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Nenhum dia de aula foi gerado.</strong><br>
                    Verifique as datas de início e fim, ou o conteúdo das aulas.
                </div>
            `;
        } else {
            html += '<div class="table-responsive">';
            
            // Processar cada dia
            Object.values(cronograma).forEach(dia => {
                html += `
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2">
                            <i class="fas fa-calendar-day text-primary"></i>
                            ${this.formatarData(dia.data)} - ${dia.dia_semana}
                        </h5>
                        <table class="table table-sm table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th width="15%">Horário</th>
                                    <th width="60%">Conteúdo</th>
                                    <th width="15%">Duração</th>
                                    <th width="10%">Tipo</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                dia.itens.forEach(item => {
                    const tipoClass = this.getTipoClass(item.tipo);
                    const tipoIcon = this.getTipoIcon(item.tipo);
                    
                    html += `
                        <tr class="${tipoClass}">
                            <td>
                                <strong>${item.horario_inicio || '--'} - ${item.horario_fim || '--'}</strong>
                            </td>
                            <td>
                                ${tipoIcon} ${item.nome}
                            </td>
                            <td>
                                ${item.duracao_minutos} min
                            </td>
                            <td>
                                <span class="badge ${this.getTipoBadge(item.tipo)}">${this.getTipoLabel(item.tipo)}</span>
                            </td>
                        </tr>
                    `;
                });
                
                html += `
                            </tbody>
                        </table>
                    </div>
                `;
            });
            
            html += '</div>';
        }

        // Botões de ação
        html += `
            <div class="text-center mt-4">
                <button class="btn btn-success me-2" id="btn-salvar-cronograma" data-turma-id="${turma_id}">
                    <i class="fas fa-save"></i> Salvar no Sistema
                </button>
                <button class="btn btn-primary me-2" id="btn-baixar-pdf">
                    <i class="fas fa-download"></i> Baixar PDF
                </button>
                <button class="btn btn-outline-secondary" id="btn-imprimir">
                    <i class="fas fa-print"></i> Imprimir
                </button>
            </div>
        `;

        resultDiv.innerHTML = html;
    }

    getTipoClass(tipo) {
        const classes = {
            'aula': '',
            'intervalo': 'table-warning',
            'almoco': 'table-info'
        };
        return classes[tipo] || '';
    }

    getTipoIcon(tipo) {
        const icons = {
            'aula': '<i class="fas fa-book text-success"></i>',
            'intervalo': '<i class="fas fa-coffee text-warning"></i>',
            'almoco': '<i class="fas fa-utensils text-info"></i>'
        };
        return icons[tipo] || '<i class="fas fa-circle"></i>';
    }

    getTipoBadge(tipo) {
        const badges = {
            'aula': 'bg-success',
            'intervalo': 'bg-warning text-dark',
            'almoco': 'bg-info'
        };
        return badges[tipo] || 'bg-secondary';
    }

    getTipoLabel(tipo) {
        const labels = {
            'aula': 'Aula',
            'intervalo': 'Pausa',
            'almoco': 'Almoço'
        };
        return labels[tipo] || 'Outro';
    }

    formatarData(dataStr) {
        const data = new Date(dataStr + 'T00:00:00');
        return data.toLocaleDateString('pt-BR');
    }

    async salvarCronograma() {
        const turmaId = document.querySelector('#btn-salvar-cronograma').dataset.turmaId;
        
        if (!turmaId) {
            this.showError('ID da turma não encontrado');
            return;
        }

        try {
            const formData = new FormData();
            formData.append('action', 'salvar');
            formData.append('turma_id', turmaId);

            const response = await fetch('index.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                this.showSuccess('Cronograma salvo com sucesso!');
            } else {
                this.showError(result.error || 'Erro ao salvar cronograma');
            }

        } catch (error) {
            console.error('Erro:', error);
            this.showError('Erro de conexão ao salvar.');
        }
    }

    baixarPDF() {
        // Implementar geração de PDF
        // Pode usar bibliotecas como jsPDF ou enviar para o backend gerar
        alert('Funcionalidade de PDF em desenvolvimento');
    }

    imprimirCronograma() {
        // Criar uma versão para impressão
        const conteudo = document.getElementById('cronograma-result').innerHTML;
        const janela = window.open('', '_blank');
        
        janela.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Cronograma - Impressão</title>
                <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
                <style>
                    @media print {
                        .btn { display: none !important; }
                        body { font-size: 12px; }
                    }
                </style>
            </head>
            <body>
                <div class="container">
                    ${conteudo}
                </div>
            </body>
            </html>
        `);
        
        janela.document.close();
        janela.print();
    }

    showError(message) {
        const resultDiv = document.getElementById('cronograma-result');
        resultDiv.style.display = 'block';
        resultDiv.innerHTML = `
            <div class="alert alert-danger text-center">
                <i class="fas fa-exclamation-circle"></i>
                <strong>Erro:</strong> ${message}
            </div>
        `;
    }

    showSuccess(message) {
        const resultDiv = document.getElementById('cronograma-result');
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-success alert-dismissible fade show';
        alertDiv.innerHTML = `
            <i class="fas fa-check-circle"></i>
            <strong>Sucesso:</strong> ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        resultDiv.insertBefore(alertDiv, resultDiv.firstChild);
        
        // Auto-remover após 3 segundos
        setTimeout(() => {
            alertDiv.remove();
        }, 3000);
    }
}

// Inicializar quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', () => {
    new CronogramaManager();
});

// Funções utilitárias globais
window.CronogramaUtils = {
    // Exemplo de CSV para demonstração
    exemploCSV: `Matemática Básica,90,quarta,09:00,1
História do Brasil,60,,,2
Matemática Avançada,90,quarta,10:30,1
Geografia,45,,,3
Física Básica,75,sexta,14:00,
Química,60,,,4
Literatura,45,,,5`,

    // Inserir exemplo no textarea
    inserirExemplo() {
        const textarea = document.getElementById('conteudo_csv');
        if (textarea) {
            textarea.value = this.exemploCSV;
        }
    }
};