<?= $this->include('partials/header') ?>

<main class="dc-content">
    <div class="dc-page-heading">
        <div>
            <a class="dc-back-button" href="/pre-vendas/<?= $preorderId ?>">
                <i class="bi bi-arrow-left"></i> Voltar para pré-venda
            </a>
            <h1 class="dc-page-title mt-2">Ajustar pagamento</h1>
            <p class="dc-page-subtitle">
                Altere apenas pagamentos lançados incorretamente. O ajuste ficará registrado no histórico financeiro.
            </p>
        </div>
    </div>

    <?php if (session('errors')): ?>
        <div class="alert alert-danger"><?= implode('<br>', array_map('esc', session('errors'))) ?></div>
    <?php endif ?>

    <form class="card card-body"
        method="post"
        action="/pre-vendas/<?= $preorderId ?>/pagamentos/<?= $payment['id'] ?>/editar">
        <?= csrf_field() ?>

        <div class="row g-3">
            <div class="col-md-4">
                <span class="dc-label">Valor registrado</span>
                <strong class="d-block fs-5">R$ <?= number_format((float) $payment['amount'], 2, ',', '.') ?></strong>
            </div>
            <div class="col-md-4">
                <span class="dc-label">Data do pagamento</span>
                <strong class="d-block fs-5"><?= esc(date('d/m/Y', strtotime($payment['paid_at']))) ?></strong>
            </div>
            <div class="col-md-4">
                <span class="dc-label">Limite disponível</span>
                <strong class="d-block fs-5">R$ <?= number_format((float) $maximumAmount, 2, ',', '.') ?></strong>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="payment-amount">Novo valor</label>
                <input class="form-control"
                    id="payment-amount"
                    name="amount"
                    type="number"
                    min="0.01"
                    max="<?= esc($maximumAmount) ?>"
                    step="0.01"
                    value="<?= esc(old('amount', $payment['amount'])) ?>"
                    required>
                <div class="form-text">O limite considera os demais pagamentos já registrados nesta pré-venda.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="payment-reason">Motivo do ajuste (opcional)</label>
                <input class="form-control"
                    id="payment-reason"
                    name="reason"
                    maxlength="500"
                    value="<?= esc(old('reason')) ?>"
                    placeholder="Ex.: valor digitado incorretamente">
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a class="btn btn-light" href="/pre-vendas/<?= $preorderId ?>">Cancelar</a>
            <button class="btn btn-primary" type="submit">Salvar ajuste</button>
        </div>
    </form>
</main>

<?= $this->include('partials/footer') ?>
