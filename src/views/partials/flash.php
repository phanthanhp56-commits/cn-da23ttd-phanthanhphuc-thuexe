<?php if ($flash): ?><div class="flash <?= h($flash['type'] === 'error' ? 'error' : '') ?>"><?= h($flash['message']) ?></div><?php endif; ?>
