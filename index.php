<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$host = "localhost";
$usuario = "appuser";
$senha = "Vivi@789";
$banco = "meusistema_db";

$conn = mysqli_connect($host, $usuario, $senha, $banco);
if (!$conn) {
    die("Erro na conexão com o banco de dados: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");

$mensagem = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'inserir') {
    $titulo = mysqli_real_escape_string($conn, trim($_POST['titulo'] ?? ''));
    $descricao = mysqli_real_escape_string($conn, trim($_POST['descricao'] ?? ''));
    $status = mysqli_real_escape_string($conn, trim($_POST['status'] ?? 'pendente'));

    if ($titulo !== "" && $descricao !== "") {
        $sql_insert = "INSERT INTO tarefas (titulo, descricao, status) VALUES ('$titulo', '$descricao', '$status')";
        if (mysqli_query($conn, $sql_insert)) {
            $mensagem = "Tarefa cadastrada com sucesso!";
        } else {
            $mensagem = "Erro ao inserir: " . mysqli_error($conn);
        }
    } else {
        $mensagem = "Preencha título e descrição.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'], $_POST['id'])) {
    $id = (int) $_POST['id'];
    if ($_POST['acao'] === 'concluir') {
        mysqli_query($conn, "UPDATE tarefas SET status = 'concluida' WHERE id = $id");
        $mensagem = "Tarefa marcada como concluída!";
    } elseif ($_POST['acao'] === 'excluir') {
        mysqli_query($conn, "DELETE FROM tarefas WHERE id = $id");
        $mensagem = "Tarefa removida!";
    }
}

$tarefas = [];
$res = mysqli_query($conn, "SELECT id, titulo, descricao, status, criado_em FROM tarefas ORDER BY id DESC");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $tarefas[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>FocoDiário - Controle de Tarefas</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 720px; margin: 32px auto; padding: 0 16px; background: #f5f6f8; color: #222; }
    h1 { margin-bottom: 16px; }
    form { background: #fff; padding: 16px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
    input, textarea, select, button { width: 100%; box-sizing: border-box; padding: 10px; margin-top: 8px; margin-bottom: 12px; border-radius: 6px; border: 1px solid #ccc; font-size: 14px; }
    button { background: #1f6feb; color: #fff; border: none; font-weight: bold; cursor: pointer; }
    button:hover { background: #1757c2; }
    .msg { background: #e6f4ea; color: #137333; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
    .card { background: #fff; padding: 14px; border-radius: 8px; margin-bottom: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.06); }
    .acoes { display: flex; gap: 8px; }
    .acoes button { width: auto; padding: 6px 12px; margin: 0; font-size: 13px; }
    .btn-del { background: #c5221f; }
  </style>
</head>
<body>
  <h1>FocoDiário - Controle de Tarefas</h1>

  <?php if ($mensagem !== ""): ?>
    <div class="msg"><?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

  <form method="POST">
    <input type="hidden" name="acao" value="inserir">
    <label>Título</label>
    <input type="text" name="titulo" required placeholder="Ex.: Revisar configuração do Apache">

    <label>Descrição</label>
    <textarea name="descricao" rows="3" required placeholder="Detalhes da tarefa..."></textarea>

    <label>Status</label>
    <select name="status">
      <option value="pendente">pendente</option>
      <option value="em_andamento">em_andamento</option>
      <option value="concluida">concluida</option>
    </select>

    <button type="submit">Salvar tarefa</button>
  </form>

  <?php if (empty($tarefas)): ?>
    <p>Nenhuma tarefa cadastrada ainda.</p>
  <?php else: ?>
    <?php foreach ($tarefas as $t): ?>
      <div class="card">
        <strong><?= htmlspecialchars($t['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
        <span>(<?= htmlspecialchars($t['status'], ENT_QUOTES, 'UTF-8') ?>)</span>
        <p><?= nl2br(htmlspecialchars($t['descricao'], ENT_QUOTES, 'UTF-8')) ?></p>
        <div class="acoes">
          <form method="POST" style="margin:0;padding:0;background:none;box-shadow:none;">
            <input type="hidden" name="acao" value="concluir">
            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
            <button type="submit">Concluir</button>
          </form>
          <form method="POST" style="margin:0;padding:0;background:none;box-shadow:none;">
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
            <button type="submit" class="btn-del">Excluir</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>