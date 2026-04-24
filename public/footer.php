  </div><!-- /content -->
</div><!-- /main -->
</div><!-- /app -->

<div class="toast" id="toast">
  <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
  <span id="toast-msg">Dados salvos</span>
</div>

<script>
// Passa os dados do PHP para o JavaScript
window.APP = {
  usuarioId: <?php echo json_encode($_SESSION['usuario_id']); ?>,
  empresaId: <?php echo json_encode($_SESSION['empresa_id']); ?>,
  cargo: <?php echo json_encode($_SESSION['cargo']); ?>,
  anoAtual: <?php echo date('Y'); ?>,
  mesAtual: <?php echo date('n'); ?>
};
</script>
<script src="js/app.js"></script>
</body>
</html>
