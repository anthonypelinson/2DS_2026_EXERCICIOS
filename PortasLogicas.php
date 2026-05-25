<?php
// 1. Recupera o estado atual vindo do formulário (ou define o padrão)
$inputA = isset($_POST['inputA']) ? (int)$_POST['inputA'] : 0;
$inputB = isset($_POST['inputB']) ? (int)$_POST['inputB'] : 0;
$gate = isset($_POST['gate']) ? $_POST['gate'] : 'AND';

// 2. Processa a ação do clique do usuário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'toggleA') {
        $inputA = $inputA ? 0 : 1;
    } elseif ($action === 'toggleB') {
        $inputB = $inputB ? 0 : 1;
    } elseif (strpos($action, 'setGate_') === 0) {
        $gate = str_replace('setGate_', '', $action);
    }
}

// 3. Calcula a saída com base na porta selecionada
$output = 0;
switch ($gate) {
    case 'AND':
        $output = $inputA && $inputB;
        break;
    case 'OR':
        $output = $inputA || $inputB;
        break;
    case 'XOR':
        $output = $inputA ^ $inputB;
        break;
    case 'NAND':
        $output = !($inputA && $inputB);
        break;
    case 'NOR':
        $output = !($inputA || $inputB);
        break;
    case 'NOT':
        $output = !$inputA; // NOT ignora a entrada B
        break;
}
// Garante o retorno como 0 ou 1
$output = $output ? 1 : 0;

// Descrições pedagógicas para o "Modo Jogo/Simulador"
$descriptions = [
    'AND'  => 'A saída será 1 somente se AMBAS as entradas forem 1.',
    'OR'   => 'A saída será 1 se PELO MENOS UMA das entradas for 1.',
    'XOR'  => 'A saída será 1 se as entradas forem DIFERENTES entre si.',
    'NAND' => 'Inverso da AND. A saída será 0 somente se ambas as entradas forem 1.',
    'NOR'  => 'Inverso da OR. A saída será 1 somente se ambas as entradas forem 0.',
    'NOT'  => 'Inversor. Transforma 0 em 1 e vice-versa. (Ignora a Entrada B).'
];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulador de Portas Lógicas</title>
    <style>
        :root {
            --bg-color: #0f172a;
            --card-bg: #1e293b;
            --text-color: #f8fafc;
            --primary-glow: #38bdf8;
            --color-on: #22c55e;
            --color-off: #ef4444;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-color);
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        h1 {
            margin-bottom: 5px;
            color: var(--primary-glow);
            text-shadow: 0 0 10px rgba(56, 189, 248, 0.3);
        }

        p.subtitle {
            color: #94a3b8;
            margin-bottom: 30px;
        }

        .simulator-container {
            background-color: var(--card-bg);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            max-width: 800px;
            width: 100%;
        }

        /* Layout em colunas: Entradas -> Porta -> Saída */
        .grid-layout {
            display: grid;
            grid-template-columns: 1fr 1.5fr 1fr;
            gap: 20px;
            align-items: center;
            text-align: center;
        }

        .column {
            display: flex;
            flex-direction: column;
            gap: 20px;
            align-items: center;
        }

        /* Estilização dos painéis */
        .panel-title {
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            margin-bottom: 10px;
        }

        /* Botões de Alternância (Inputs) */
        .btn-toggle {
            background: #334155;
            border: 2px solid #475569;
            color: white;
            padding: 20px;
            font-size: 1.5rem;
            font-weight: bold;
            border-radius: 12px;
            cursor: pointer;
            width: 80px;
            height: 80px;
            transition: all 0.2s ease;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.3);
        }

        .btn-toggle:hover {
            transform: scale(1.05);
        }

        .btn-toggle.state-1 {
            border-color: var(--color-on);
            box-shadow: 0 0 15px rgba(34, 197, 94, 0.4);
            background-color: rgba(34, 197, 94, 0.1);
            color: var(--color-on);
        }

        .btn-toggle.state-0 {
            border-color: var(--color-off);
            box-shadow: 0 0 15px rgba(239, 68, 68, 0.4);
            background-color: rgba(239, 68, 68, 0.1);
            color: var(--color-off);
        }

        /* Desabilita visualmente a entrada B se a porta for NOT */
        .disabled-input {
            opacity: 0.2;
            pointer-events: none;
        }

        /* Seleção de Portas */
        .gate-selector {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            width: 100%;
        }

        .btn-gate {
            background-color: #334155;
            border: 2px solid transparent;
            color: #94a3b8;
            padding: 12px 5px;
            font-weight: bold;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-gate:hover {
            background-color: #475569;
            color: white;
        }

        .btn-gate.active {
            background-color: #0284c7;
            color: white;
            border-color: var(--primary-glow);
            box-shadow: 0 0 15px rgba(56, 189, 248, 0.4);
        }

        /* Display de Saída */
        .output-display {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: bold;
            transition: all 0.3s ease;
            border: 4px solid #475569;
        }

        .output-display.out-1 {
            background-color: rgba(34, 197, 94, 0.2);
            border-color: var(--color-on);
            color: var(--color-on);
            box-shadow: 0 0 30px var(--color-on);
        }

        .output-display.out-0 {
            background-color: rgba(239, 68, 68, 0.1);
            border-color: var(--color-off);
            color: var(--color-off);
            box-shadow: 0 0 15px rgba(239, 68, 68, 0.2);
        }

        /* Rodapé de ajuda técnica */
        .info-box {
            margin-top: 30px;
            background-color: #111827;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid var(--primary-glow);
            font-size: 0.95rem;
            color: #cbd5e1;
        }
    </style>
</head>
<body>

    <h1>Simulador de Portas Lógicas</h1>
    <p class="subtitle">Interação puramente via PHP & CSS (Sem JavaScript)</p>

    <div class="simulator-container">
        <form method="POST" action="">
            
            <input type="hidden" name="inputA" value="<?php echo $inputA; ?>">
            <input type="hidden" name="inputB" value="<?php echo $inputB; ?>">
            <input type="hidden" name="gate" value="<?php echo $gate; ?>">

            <div class="grid-layout">
                
                <div class="column">
                    <div class="panel-title">Entradas</div>
                    
                    <div>
                        <span style="display:block; font-size:0.8rem; margin-bottom:5px;">A</span>
                        <button type="submit" name="action" value="toggleA" class="btn-toggle state-<?php echo $inputA; ?>">
                            <?php echo $inputA; ?>
                        </button>
                    </div>
                    
                    <div class="<?php echo ($gate === 'NOT') ? 'disabled-input' : ''; ?>">
                        <span style="display:block; font-size:0.8rem; margin-bottom:5px;">B</span>
                        <button type="submit" name="action" value="toggleB" class="btn-toggle state-<?php echo $inputB; ?>">
                            <?php echo $inputB; ?>
                        </button>
                    </div>
                </div>

                <div class="column">
                    <div class="panel-title">Porta Selecionada</div>
                    <div style="font-size: 2.5rem; font-weight: bold; color: var(--primary-glow); margin-bottom: 10px;">
                        <?php echo $gate; ?>
                    </div>
                    
                    <div class="gate-selector">
                        <?php
                        $gatesList = ['AND', 'OR', 'XOR', 'NAND', 'NOR', 'NOT'];
                        foreach ($gatesList as $g) {
                            $activeClass = ($gate === $g) ? 'active' : '';
                            echo "<button type='submit' name='action' value='setGate_$g' class='btn-gate $activeClass'>$g</button>";
                        }
                        ?>
                    </div>
                </div>

                <div class="column">
                    <div class="panel-title">Saída (Result)</div>
                    <div class="output-display out-<?php echo $output; ?>">
                        <?php echo $output; ?>
                    </div>
                </div>

            </div>

        </form>

        <div class="info-box">
            <strong>Regra da Porta <?php echo $gate; ?>:</strong> <?php echo $descriptions[$gate]; ?>
        </div>
    </div>

</body>
</html>