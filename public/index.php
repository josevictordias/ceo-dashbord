<?php include 'header.php'; ?>

<!-- DASHBOARD PAGE -->
<div class="page active" id="page-dashboard">
    <div class="kpi-row">
        <!-- KPIs serão preenchidos via JS/AJAX após carregar dados do PHP -->
        <div class="kpi-card kc-all">
          <div class="kpi-lbl"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>Total de Métricas</div>
          <div class="kpi-num" id="kpi-total">0</div><div class="kpi-sub">métricas ativas</div>
        </div>
        <div class="kpi-card kc-green">
          <div class="kpi-lbl"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>No Alvo</div>
          <div class="kpi-num" id="kpi-green" style="color:var(--green)">0</div><div class="kpi-sub">atingindo ou superando</div>
        </div>
        <div class="kpi-card kc-yellow">
          <div class="kpi-lbl"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>Atenção</div>
          <div class="kpi-num" id="kpi-yellow" style="color:var(--yellow)">0</div><div class="kpi-sub">requer acompanhamento</div>
        </div>
        <div class="kpi-card kc-red">
          <div class="kpi-lbl"><svg viewBox="0 0 24 24"><polygon points="7.86 2 16.14 2 22 7.86 22 16.14 16.14 22 7.86 22 2 16.14 2 7.86 7.86 2"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>Crítico</div>
          <div class="kpi-num" id="kpi-red" style="color:var(--red)">0</div><div class="kpi-sub">ação imediata necessária</div>
        </div>
    </div>

    <div class="extra-row">
        <!-- Lucro Inteligente -->
        <div class="extra-card ec-profit">
          <div class="extra-lbl">
            <svg viewBox="0 0 24 24"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
            Lucro Líquido (Automático)
          </div>
          <div class="extra-num" id="ov-profit" style="color:var(--green)">R$ —</div>
          <div class="extra-sub" id="profit-details" style="font-size:9px; color:var(--text3); margin-top:5px;">
            Faturamento - Ads - Custos Fixos
          </div>
        </div>

        <!-- Velocímetro -->
        <div class="extra-card" style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:14px">
          <div class="extra-lbl" style="align-self:flex-start">Performance Geral</div>
          <div class="gauge-wrap">
            <canvas id="gauge-c" width="110" height="58"></canvas>
            <div class="gauge-score" id="gauge-score">—</div>
          </div>
          <div class="gauge-status" id="gauge-status" style="color:var(--text3)">Sem dados</div>
        </div>

        <!-- Alerta IA -->
        <div class="extra-card ec-alert" id="alert-card">
          <div class="extra-lbl">Insight do Agente de IA</div>
          <div class="alert-signal">
            <div class="alert-bulb" id="ai-bulb" style="background:var(--accent-dim);">
              <svg viewBox="0 0 24 24" style="stroke:var(--accent);"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
            <div>
              <div class="alert-ttl" id="ai-status">Pronto para analisar</div>
              <button class="btn btn-gold" onclick="askAI()" style="padding:2px 8px; font-size:10px; margin-top:4px;">Analisar Dados</button>
            </div>
          </div>
          <div id="ai-summary" style="font-size:10px; color:var(--text2); margin-top:5px; line-height:1.4;">Clique para gerar um diagnóstico inteligente.</div>
        </div>

        <!-- Faturamento + Ads -->
        <div class="extra-card ec-revenue">
          <div class="extra-lbl">Faturamento Mensal</div>
          <div class="extra-num" id="ov-revenue" style="color:var(--accent)">R$ —</div>
          <div style="margin-top:10px;padding-top:10px;border-top:1px solid var(--border)">
            <div class="extra-lbl">Investimento em Ads</div>
            <div class="extra-num" id="ov-ads" style="color:var(--blue);font-size:17px">R$ —</div>
          </div>
        </div>
    </div>

    <!-- ROI PLANNER -->
    <div class="roi-card">
        <div class="roi-group">
          <div class="roi-label">Preço do Produto</div>
          <div class="roi-input-wrap">
            <span>R$</span>
            <input class="roi-inp" id="roi-price" placeholder="7.000">
          </div>
        </div>
        <div class="roi-group">
          <div class="roi-label">ROI Desejado</div>
          <div class="roi-input-wrap">
            <input class="roi-inp" id="roi-target" placeholder="5">
            <span>x</span>
          </div>
        </div>
        <div class="roi-group">
          <div class="roi-label">Sugestão de CAC</div>
          <div class="roi-num" id="roi-suggested-cac" style="font-family:'DM Serif Display',serif; font-size: 18px; color: var(--accent);">R$ 0,00</div>
        </div>
        <button class="roi-btn" onclick="applySmartGoals()">Configurar Metas</button>
    </div>

    <div class="crit-lbl">Métricas Críticas</div>
    <div class="crit-grid" id="crit-grid"></div>
</div>

<!-- METRICS PAGE -->
<div class="page" id="page-metrics">
    <div class="period-bar">
        <span class="period-lbl">Semana:</span>
        <button class="pw-btn active" id="pw0" onclick="selWeek(0)">S1</button>
        <button class="pw-btn" id="pw1" onclick="selWeek(1)">S2</button>
        <button class="pw-btn" id="pw2" onclick="selWeek(2)">S3</button>
        <button class="pw-btn" id="pw3" onclick="selWeek(3)">S4</button>
        <button class="pw-btn" id="pw4" onclick="selWeek(4)">Restante</button>
        <span style="font-size:10px; color:var(--text3); margin-left:auto;">Cargo: <?php echo ucfirst($cargo); ?></span>
    </div>
    <div id="sec-container">
        <!-- Categorias e Métricas via AJAX -->
    </div>
    <?php if (isCEO()): ?>
    <button class="add-sec-btn" onclick="addSection()">
        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Nova Categoria
    </button>
    <?php endif; ?>
</div>

<!-- HISTORY PAGE -->
<div class="page" id="page-history">
    <div class="hist-ctrl">
        <div class="hist-year-lbl">Ano:</div>
        <input type="number" id="hist-year" class="hist-year-inp" value="<?php echo date('Y'); ?>" onchange="renderHist()">
        <select id="hist-sel" class="hist-sel" onchange="renderHist()">
            <option value="">— Selecione uma métrica —</option>
        </select>
    </div>
    <div id="hist-wrap"></div>
</div>

<!-- NOTES PAGE -->
<div class="page" id="page-notes">
    <div class="notes-grid">
        <div class="note-card">
            <div class="note-hdr">
                <div class="note-ico gold"><svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg></div>
                <div class="note-ttl">Ideias de Melhoria</div>
            </div>
            <textarea id="note-ideas" class="note-ta" placeholder="O que podemos melhorar no processo?" onchange="save()"></textarea>
        </div>
        <div class="note-card">
            <div class="note-hdr">
                <div class="note-ico blue"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
                <div class="note-ttl">Planos de Ação</div>
            </div>
            <textarea id="note-plans" class="note-ta" placeholder="Quais os próximos passos práticos?" onchange="save()"></textarea>
        </div>
    </div>
</div>

<!-- SETTINGS PAGE -->
<div class="page" id="page-settings">
    <div class="sec-block">
        <div class="sec-hdr">
            <div class="sec-ico"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
            <div class="sec-name">Assistente de IA (OpenAI)</div>
        </div>
        
        <div style="padding:20px; background:var(--bg2); border-radius:var(--radius); margin-top:10px;">
            <div style="margin-bottom:20px;">
                <h4 style="font-size:13px; margin-bottom:10px;">Conexão com OpenAI</h4>
                <div class="field">
                    <label>Chave de API (OpenAI API Key)</label>
                    <div style="display:flex; gap:10px;">
                        <input type="password" id="settings-openai-key" class="ci" style="background:var(--bg3); border:1px solid var(--border);" placeholder="sk-...">
                        <button class="btn" onclick="testAIConnection()">Testar</button>
                    </div>
                    <div id="ai-conn-status" style="font-size:11px; margin-top:5px; color:var(--text3);">Status: Não verificado</div>
                </div>
                <button class="btn btn-gold" onclick="saveAISettings()">Salvar Chave</button>
            </div>
            
            <hr style="border:none; border-top:1px solid var(--border); margin:20px 0;">
            
            <div>
                <h4 style="font-size:13px; margin-bottom:10px;">Prompt do Agente CEO</h4>
                <div class="field">
                    <label>Personalidade e Contexto do Agente</label>
                    <textarea id="settings-openai-prompt" class="note-ta" style="min-height:100px;" placeholder="Ex: Você é meu assistente estratégico de negócios. Minha empresa é uma..."></textarea>
                    <div style="font-size:11px; color:var(--text3); margin-top:5px;">Este prompt define como o agente analisa seus dados.</div>
                </div>
                <button class="btn btn-gold" onclick="saveAISettings()">Salvar Prompt</button>
            </div>
        </div>
    </div>

    <div class="sec-block" style="margin-top:20px;">
        <div class="sec-hdr">
            <div class="sec-ico"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
            <div class="sec-name">Automação & Webhooks</div>
        </div>
        <div style="padding:20px; background:var(--bg2); border-radius:var(--radius); margin-top:10px;">
            <p style="font-size:12px; color:var(--text2); margin-bottom:15px;">Use a URL abaixo para conectar ferramentas como Cal.com, Hotmart, Stripe ou Typeform.</p>
            <div class="field">
                <label>Sua URL de Webhook</label>
                <div style="display:flex; gap:10px;">
                    <input type="text" readonly value="<?php echo 'https://'.$_SERVER['HTTP_HOST'].'/api/webhook.php?id='.$empresa_id; ?>" class="ci" style="background:var(--bg4); border:1px solid var(--border); color:var(--text2); cursor:default;">
                    <button class="btn" onclick="copyWebhook()">Copiar</button>
                </div>
            </div>
            <div style="font-size:10px; color:var(--text3); border-top:1px solid var(--border); padding-top:10px;">
                Os eventos recebidos serão processados e as métricas correspondentes serão atualizadas automaticamente na semana atual.
            </div>
        </div>
    <div class="sec-block" style="margin-top:20px;">
        <div class="sec-hdr">
            <div class="sec-ico"><svg viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg></div>
            <div class="sec-name">Facebook Marketing API</div>
        </div>
        <div style="padding:20px; background:var(--bg2); border-radius:var(--radius); margin-top:10px;">
            <div class="field">
                <label>Token de Acesso do Usuário</label>
                <input type="password" id="settings-fb-token" class="ci" style="background:var(--bg3); border:1px solid var(--border);" placeholder="EAAB...">
            </div>
            <div class="field">
                <label>ID da Conta de Anúncios (act_...)</label>
                <input type="text" id="settings-fb-account" class="ci" style="background:var(--bg3); border:1px solid var(--border);" placeholder="act_123456789">
            </div>
            <button class="btn btn-gold" onclick="saveFBSettings()">Conectar e Sincronizar</button>
            <div id="fb-status" style="font-size:11px; margin-top:10px; color:var(--text3);">Status: Desconectado</div>
        </div>
    </div>
</div>

<!-- MODAL IMPORTAÇÃO -->
<div id="modal-import" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div class="wizard-box" style="max-width:480px; background:var(--bg); border:1px solid var(--border); border-radius:var(--radius); padding:40px; box-shadow:0 10px 40px rgba(0,0,0,0.1);">
        <h2 style="font-size:22px; font-weight:800; margin-bottom:12px;">Importar Dados (CSV)</h2>
        <p style="font-size:14px; color:var(--text2); margin-bottom:24px;">Envie um arquivo CSV com as colunas: <b>Métrica, Ano, Mês, Semana, Valor</b>.</p>
        <div class="field">
            <input type="file" id="csv-file" accept=".csv" style="padding:20px; border:2px dashed var(--border); width:100%; border-radius:12px;">
        </div>
        <div class="btns" style="margin-top:20px; display:flex; gap:12px;">
            <button class="btn" style="flex:1;" onclick="closeImport()">Cancelar</button>
            <button class="btn btn-primary" style="flex:1; background:var(--text); color:var(--bg); border:none;" onclick="uploadCSV()">Processar Arquivo</button>
        </div>
        <div id="import-log" style="margin-top:15px; font-size:11px; max-height:100px; overflow-y:auto; color:var(--text3);"></div>
    </div>
</div>

<?php include 'footer.php'; ?>
