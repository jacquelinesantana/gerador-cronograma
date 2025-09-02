<?php
// controllers/CronogramaController.php

require_once 'models/Turma.php';
require_once 'models/Aula.php';
require_once 'models/Cronograma.php';

class CronogramaController {
    private $turmaModel;
    private $aulaModel;
    private $cronogramaModel;
    
    public function __construct() {
        $this->turmaModel = new Turma();
        $this->aulaModel = new Aula();
        $this->cronogramaModel = new Cronograma();
    }
    
    public function index() {
        // Retorna a view principal (já criamos no HTML)
        include 'views/index.html';
    }
    
    public function gerarCronograma() {
        header('Content-Type: application/json');
        
        try {
            // Receber dados do POST
            $dadosTurma = [
                'nome' => $_POST['nome_turma'] ?? '',
                'instrutor' => $_POST['instrutor'] ?? '',
                'instituicao' => $_POST['instituicao'] ?? '',
                'logo_instituicao' => $_POST['logo_instituicao'] ?? '',
                'duracao_curso' => (int)($_POST['duracao_curso'] ?? 8),
                'horario_inicio' => $_POST['horario_inicio'] ?? '08:00',
                'horario_fim' => $_POST['horario_fim'] ?? '18:00',
                'data_inicio' => $_POST['data_inicio'] ?? date('Y-m-d'),
                'data_fim' => $_POST['data_fim'] ?? date('Y-m-d', strtotime('+30 days')),
                'max_pausas' => (int)($_POST['max_pausas'] ?? 2),
                'tempo_pausa' => (int)($_POST['tempo_pausa'] ?? 15)
            ];
            
            // Processar CSV das aulas
            $csvData = $_POST['conteudo_csv'] ?? '';
            $aulas = $this->processarCSV($csvData);
            
            if (empty($aulas)) {
                throw new Exception('Nenhuma aula encontrada no CSV');
            }
            
            // Criar turma no banco
            $turmaId = $this->turmaModel->criarTurma($dadosTurma);
            
            // Salvar aulas no banco
            foreach ($aulas as $index => $aula) {
                $aula['ordem'] = $index + 1;
                $this->aulaModel->criarAula($turmaId, $aula);
            }
            
            // Gerar cronograma
            $cronograma = $this->gerarCronogramaAutomatico($turmaId, $dadosTurma, $aulas);
            
            echo json_encode([
                'success' => true,
                'turma_id' => $turmaId,
                'cronograma' => $cronograma,
                'dados_turma' => $dadosTurma
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    private function processarCSV($csvData) {
        $aulas = [];
        $lines = explode("\n", trim($csvData));
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            
            $campos = str_getcsv($line);
            
            if (count($campos) >= 2) {
                $aulas[] = [
                    'nome' => trim($campos[0]),
                    'duracao_minutos' => (int)trim($campos[1]),
                    'dia_semana_preferido' => !empty(trim($campos[2] ?? '')) ? $this->normalizarDiaSemana(trim($campos[2])) : null,
                    'horario_inicio_preferido' => !empty(trim($campos[3] ?? '')) ? trim($campos[3]) : null,
                    'sequencia' => !empty(trim($campos[4] ?? '')) ? (int)trim($campos[4]) : null
                ];
            }
        }
        
        return $aulas;
    }
    
    private function normalizarDiaSemana($dia) {
        $dias = [
            'segunda' => 'monday',
            'terça' => 'tuesday', 'terca' => 'tuesday',
            'quarta' => 'wednesday',
            'quinta' => 'thursday',
            'sexta' => 'friday',
            'sábado' => 'saturday', 'sabado' => 'saturday',
            'domingo' => 'sunday'
        ];
        
        $dia = strtolower($dia);
        return $dias[$dia] ?? null;
    }
    
    private function gerarCronogramaAutomatico($turmaId, $dadosTurma, $aulas) {
        $cronograma = [];
        
        // Configurações
        $dataInicio = new DateTime($dadosTurma['data_inicio']);
        $dataFim = new DateTime($dadosTurma['data_fim']);
        $horaInicio = $dadosTurma['horario_inicio'];
        $horaFim = $dadosTurma['horario_fim'];
        $duracaoCurso = $dadosTurma['duracao_curso'];
        $maxPausas = $dadosTurma['max_pausas'];
        $tempoPausa = $dadosTurma['tempo_pausa'];
        
        // Calcular total de minutos disponíveis por dia
        $horaInicioObj = DateTime::createFromFormat('H:i', $horaInicio);
        $horaFimObj = DateTime::createFromFormat('H:i', $horaFim);
        $intervaloTotal = $horaFimObj->diff($horaInicioObj);
        $minutosDisponiveis = ($intervaloTotal->h * 60) + $intervaloTotal->i;
        
        // Para cursos de 8h, descontar 1h de almoço obrigatório
        if ($duracaoCurso == 8) {
            $minutosDisponiveis -= 60;
        }
        
        // Separar aulas por tipo
        $aulasComDiaFixo = [];
        $aulasComSequencia = [];
        $aulasNormais = [];
        
        foreach ($aulas as $aula) {
            if (!empty($aula['dia_semana_preferido'])) {
                $aulasComDiaFixo[] = $aula;
            } elseif (!empty($aula['sequencia'])) {
                $aulasComSequencia[] = $aula;
            } else {
                $aulasNormais[] = $aula;
            }
        }
        
        // Agrupar aulas por sequência
        $sequencias = [];
        foreach ($aulasComSequencia as $aula) {
            $sequencias[$aula['sequencia']][] = $aula;
        }
        
        // Gerar cronograma
        $dataAtual = clone $dataInicio;
        $indexAulaNormal = 0;
        $sequenciasUsadas = [];
        
        while ($dataAtual <= $dataFim) {
            // Pular fins de semana (opcional, pode ser configurável)
            $diaSemana = $dataAtual->format('l');
            if ($diaSemana == 'Saturday' || $diaSemana == 'Sunday') {
                $dataAtual->add(new DateInterval('P1D'));
                continue;
            }
            
            $cronogramaDia = [];
            $horaAtual = DateTime::createFromFormat('H:i', $horaInicio);
            $minutosUsados = 0;
            
            // 1. Verificar se há aulas com dia fixo para este dia
            foreach ($aulasComDiaFixo as $aula) {
                if ($aula['dia_semana_preferido'] == strtolower($diaSemana)) {
                    $horaInicioAula = !empty($aula['horario_inicio_preferido']) ? 
                        DateTime::createFromFormat('H:i', $aula['horario_inicio_preferido']) : 
                        clone $horaAtual;
                    
                    $horaFimAula = clone $horaInicioAula;
                    $horaFimAula->add(new DateInterval('PT' . $aula['duracao_minutos'] . 'M'));
                    
                    $cronogramaDia[] = [
                        'tipo' => 'aula',
                        'nome' => $aula['nome'],
                        'horario_inicio' => $horaInicioAula->format('H:i'),
                        'horario_fim' => $horaFimAula->format('H:i'),
                        'duracao_minutos' => $aula['duracao_minutos']
                    ];
                    
                    $minutosUsados += $aula['duracao_minutos'];
                    $horaAtual = clone $horaFimAula;
                }
            }
            
            // 2. Verificar se há sequências para inserir
            foreach ($sequencias as $numSequencia => $aulasSequencia) {
                if (in_array($numSequencia, $sequenciasUsadas)) continue;
                
                $duracaoTotalSequencia = array_sum(array_column($aulasSequencia, 'duracao_minutos'));
                
                // Verificar se há espaço para toda a sequência
                if ($minutosUsados + $duracaoTotalSequencia <= $minutosDisponiveis) {
                    foreach ($aulasSequencia as $aulaSeq) {
                        $horaFimAula = clone $horaAtual;
                        $horaFimAula->add(new DateInterval('PT' . $aulaSeq['duracao_minutos'] . 'M'));
                        
                        $cronogramaDia[] = [
                            'tipo' => 'aula',
                            'nome' => $aulaSeq['nome'],
                            'horario_inicio' => $horaAtual->format('H:i'),
                            'horario_fim' => $horaFimAula->format('H:i'),
                            'duracao_minutos' => $aulaSeq['duracao_minutos']
                        ];
                        
                        $minutosUsados += $aulaSeq['duracao_minutos'];
                        $horaAtual = clone $horaFimAula;
                    }
                    
                    $sequenciasUsadas[] = $numSequencia;
                    break;
                }
            }
            
            // 3. Preencher com aulas normais
            while ($indexAulaNormal < count($aulasNormais) && 
                   $minutosUsados + $aulasNormais[$indexAulaNormal]['duracao_minutos'] <= $minutosDisponiveis) {
                
                $aula = $aulasNormais[$indexAulaNormal];
                $horaFimAula = clone $horaAtual;
                $horaFimAula->add(new DateInterval('PT' . $aula['duracao_minutos'] . 'M'));
                
                $cronogramaDia[] = [
                    'tipo' => 'aula',
                    'nome' => $aula['nome'],
                    'horario_inicio' => $horaAtual->format('H:i'),
                    'horario_fim' => $horaFimAula->format('H:i'),
                    'duracao_minutos' => $aula['duracao_minutos']
                ];
                
                $minutosUsados += $aula['duracao_minutos'];
                $horaAtual = clone $horaFimAula;
                $indexAulaNormal++;
            }
            
            // 4. Adicionar almoço obrigatório para cursos de 8h
            if ($duracaoCurso == 8) {
                $horarioAlmoco = DateTime::createFromFormat('H:i', '12:00');
                $fimAlmoco = DateTime::createFromFormat('H:i', '13:00');
                
                $cronogramaDia[] = [
                    'tipo' => 'almoco',
                    'nome' => 'Intervalo para Almoço',
                    'horario_inicio' => $horarioAlmoco->format('H:i'),
                    'horario_fim' => $fimAlmoco->format('H:i'),
                    'duracao_minutos' => 60
                ];
            }
            
            // 5. Adicionar pausas para completar a carga horária
            $minutosRestantes = ($duracaoCurso * 60) - $minutosUsados;
            if ($duracaoCurso == 8) $minutosRestantes -= 60; // Descontar almoço
            
            $pausasAdicionadas = 0;
            while ($minutosRestantes > 0 && $pausasAdicionadas < $maxPausas) {
                $duracaoPausa = min($tempoPausa, $minutosRestantes);
                
                $cronogramaDia[] = [
                    'tipo' => 'intervalo',
                    'nome' => 'Intervalo',
                    'duracao_minutos' => $duracaoPausa
                ];
                
                $minutosRestantes -= $duracaoPausa;
                $pausasAdicionadas++;
            }
            
            // Ordenar cronograma do dia por horário
            usort($cronogramaDia, function($a, $b) {
                if (!isset($a['horario_inicio']) || !isset($b['horario_inicio'])) {
                    return 0;
                }
                return strcmp($a['horario_inicio'], $b['horario_inicio']);
            });
            
            // Adicionar ao cronograma final
            if (!empty($cronogramaDia)) {
                $cronograma[$dataAtual->format('Y-m-d')] = [
                    'data' => $dataAtual->format('Y-m-d'),
                    'dia_semana' => $this->traduzirDiaSemana($dataAtual->format('l')),
                    'itens' => $cronogramaDia
                ];
                
                // Salvar no banco
                foreach ($cronogramaDia as $item) {
                    $this->cronogramaModel->salvarItem($turmaId, [
                        'aula_id' => null, // Pode ser melhorado para buscar o ID da aula
                        'data_aula' => $dataAtual->format('Y-m-d'),
                        'horario_inicio' => $item['horario_inicio'] ?? '00:00',
                        'horario_fim' => $item['horario_fim'] ?? '00:00',
                        'tipo' => $item['tipo'],
                        'descricao' => $item['nome']
                    ]);
                }
            }
            
            $dataAtual->add(new DateInterval('P1D'));
        }
        
        return $cronograma;
    }
    
    private function traduzirDiaSemana($diaSemana) {
        $traducoes = [
            'Monday' => 'Segunda-feira',
            'Tuesday' => 'Terça-feira',
            'Wednesday' => 'Quarta-feira',
            'Thursday' => 'Quinta-feira',
            'Friday' => 'Sexta-feira',
            'Saturday' => 'Sábado',
            'Sunday' => 'Domingo'
        ];
        
        return $traducoes[$diaSemana] ?? $diaSemana;
    }
    
    public function salvarCronograma() {
        header('Content-Type: application/json');
        
        try {
            $turmaId = $_POST['turma_id'] ?? null;
            
            if (!$turmaId) {
                throw new Exception('ID da turma não informado');
            }
            
            // O cronograma já foi salvo durante a geração
            echo json_encode([
                'success' => true,
                'message' => 'Cronograma salvo com sucesso!'
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    public function listarCronogramas() {
        header('Content-Type: application/json');
        
        try {
            $turmas = $this->turmaModel->listarTurmas();
            
            echo json_encode([
                'success' => true,
                'turmas' => $turmas
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    public function obterCronograma() {
        header('Content-Type: application/json');
        
        try {
            $turmaId = $_GET['turma_id'] ?? null;
            
            if (!$turmaId) {
                throw new Exception('ID da turma não informado');
            }
            
            $turma = $this->turmaModel->obterTurma($turmaId);
            $cronograma = $this->cronogramaModel->obterCronogramaPorTurma($turmaId);
            
            echo json_encode([
                'success' => true,
                'turma' => $turma,
                'cronograma' => $cronograma
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
}