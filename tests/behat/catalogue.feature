@local_catalogo_publico @javascript
Feature: Public catalogue discovery
  In order to find an appropriate course
  As a visitor
  I need to search the public catalogue and open course details.

  Background:
    Given the following "courses" exist:
      | fullname                              | shortname | summary                                      |
      | Catalogue regression needle course    | CATNEEDLE | Complete description marker for regression. |
      | Catalogue regression unrelated course | CATOTHER  | This course must not match the filter.       |

  Scenario: A visitor filters courses and opens the complete details page
    Given I visit "/local/catalogo_publico/index.php"
    When I filter the public catalogue by "needle"
    Then I should see "Catalogue regression needle course"
    And I should not see "Catalogue regression unrelated course"
    When I click on "Catalogue regression needle course" "link"
    Then the url should match "/local/catalogo_publico/details\.php\?id=[0-9]+"
    And I should see "Complete description marker for regression."
