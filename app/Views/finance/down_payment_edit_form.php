<?= $this->include('partials/header') ?>

<main class="dc-content">
    <div class="dc-page-heading">
        <div>
            <a class="dc-back-button" href="/pre-vendas/<?= $preorder['id'] ?>">
                <i class="bi bi-arrow-left"></i> Voltar para pré-venda
            </a>
            <h1 class="dc-page-title mt-2">Ajustar sinal</h1>
            <p class="dc-page-subtitle">
                Corrija o valor da entrada sem perder o histórico do ajuste.
            </p>
        </div>
    </div>

    <?php if (session('errors')): ?>
        <div class="alert alert-danger"><?= implode('<br>', array_map('esc', session('errors'))) ?></div>
    <?php endif ?>

    <form class="card card-body" method="post" action="/pre-vendas/<?= $preorder['id'] ?>/sinal/editar">
        <?= csrf_field() ?>

        <div class="row g-3">
            <div class="col-md-4">
                <span class="dc-label">Sinal registrado</span>
                <strong class="d-block fs-5">R$ <?= number_format((float) $preorder['down_payment_amount'], 2, ',', '.') ?></strong>
            </div>
            <div class="col-md-4">
                <span class="dc-label">Pedido</span>
                <strong class="d-block fs-5"><?= esc($preorder['reference']) ?></strong>
            </div>
            <div class="col-md-4">
                <span class="dc-label">Limite disponível</span>
                <strong class="d-block fs-5">R$ <?= number_format((float) $maximumAmount, 2, ',', '.') ?></strong>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="down-payment-amount">Novo valor do sinal</label>
                <input class="form-control"
                    id="down-payment-amount"
                    name="amount"
                    type="number"
                    min="0"
                    max="<?= esc($maximumAmount) ?>"
                    step="0.01"
                    value="<?= esc(old('amount', $preorder['down_payment_amount'])) ?>"
                    required>
                <div class="form-text">Você pode informar zero para remover uma entrada registrada por engano.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="down-payment-reason">Motivo do ajuste (opcional)</label>
                <input class="form-control"
                    id="down-payment-reason"
                    name="reason"
                    maxlength="500"
                    value="<?= esc(old('reason')) ?>"
                    placeholder="Ex.: valor digitado incorretamente">
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a class="btn btn-light" href="/pre-vendas/<?= $preorder['id'] ?>">Cancelar</a>
            <button class="btn btn-primary" type="submit">Salvar ajuste</button>
        </div>
    </form>
</main>

<?= $this->include('partials/footer') ?>
