<?php if ($items): ?>
    <section class="commitmentsFaq <?= isset($modifier) ? 'commitmentsFaq--' . $modifier : '' ?>"<?= !empty($id) ? ' id="' . esc_attr($id) . '"' : '' ?>>
        <div class=" wrapper">
            <div class="commitmentsFaq__inside">

                <?php if ($title): ?>
                    <h2 class="commitmentsFaq__title">
                        <?php if (isset($subtitle) && $subtitle): ?>
                            <span class="commitmentsFaq__subtitle"><?= $subtitle; ?></span>
                        <?php endif ?>
                        <?= $title; ?>
                    </h2>
                <?php endif ?>

                <div class="commitmentsFaq__items">
                    <?php foreach ($items as $item): ?>
                        <?php
                        // Question = vrai bouton (Tab, Entrée, Espace, état annoncé) dans un titre
                        // de niveau 3. Identifiant unique sur toute la page : la FAQ (/faq/) affiche
                        // plusieurs fois ce partial. aria-expanded et inert sont tenus à jour par
                        // src/js/components/commitmentsFaq.js (première question ouverte au chargement).
                        $answerId = wp_unique_id('commitmentsFaq-answer-');
                        ?>
                        <div class="commitmentsFaq__item">
                            <h3 class="commitmentsFaq__itemHeading">
                                <button type="button" class="commitmentsFaq__itemTitle" aria-expanded="false" aria-controls="<?= esc_attr($answerId) ?>"><?= $item['title'] ?></button>
                            </h3>
                            <div class="commitmentsFaq__itemWrapper" id="<?= esc_attr($answerId) ?>">
                                <div class="commitmentsFaq__itemText">
                                    <?= $item['text'] ?>
                                </div>
                            </div>

                        </div>
                    <?php endforeach ?>
                </div>
            </div>
        </div>
    </section>
<?php endif ?>