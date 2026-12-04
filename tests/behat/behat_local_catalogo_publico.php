<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/** Behat steps for local_catalogo_publico. */
class behat_local_catalogo_publico extends behat_base {
    /**
     * Filter the public catalogue using its stable form controls.
     *
     * @When /^I filter the public catalogue by "(?P<query_string>(?:[^"\\]|\\.)*)"$/
     */
    public function filter_public_catalogue(string $query): void {
        $form = $this->find('css', '.local-catalogo-publico__filters');
        $form->find('css', 'input[name="q"]')->setValue($query);
        $form->find('css', 'button[type="submit"]')->click();
    }
}
