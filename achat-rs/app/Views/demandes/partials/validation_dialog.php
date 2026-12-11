<dialog class="validation-dialog" data-validation-dialog>
    <form method="post" data-validation-form>
        <?= csrf_field() ?>
        <div class="validation-dialog-header">
            <h2 data-validation-title>Décision de validation</h2>
            <button class="validation-dialog-close" type="button" data-validation-close aria-label="Fermer">&times;</button>
        </div>
        <label for="validation-commentaire">Commentaire (facultatif)</label>
        <textarea id="validation-commentaire" name="commentaire" rows="4"></textarea>
        <div class="form-actions">
            <button class="button button-secondary" type="button" data-validation-close>Annuler</button>
            <button class="button button-primary" type="submit" data-validation-submit>Envoyer</button>
        </div>
    </form>
</dialog>
