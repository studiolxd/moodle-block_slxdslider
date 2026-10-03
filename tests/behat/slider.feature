@block @block_slxdslider @javascript @_file_upload @accessibility
Feature: Slider block
  In order to highlight content in a course
  As a teacher
  I need to add an accessible slider with several slides

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |

  Scenario: Add a slider with two slides and use its controls with the keyboard
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    When I add the "Slider" block
    Then I should see "This slider has no slides yet"
    And I configure the "block_slxdslider" block
    And I set the field "Seconds per slide" to "30"
    And I upload "blocks/slxdslider/tests/fixtures/slide.png" file to "Image" filemanager
    And I set the field "config_slidealt[0]" to "Blue background"
    And I set the field "config_slidetitle[0]" to "First slide"
    And I press "Add another slide"
    And I set the field "config_slidetitle[1]" to "Second slide"
    And I set the field "config_slidedescription[1]" to "Text only slide"
    And I press "Save changes"
    And I should see "First slide" in the ".block_slxdslider" "css_element"
    And the "aria-roledescription" attribute of ".block_slxdslider .slxdslider" "css_element" should contain "carousel"
    And the "alt" attribute of ".block_slxdslider .slxdslider-slide.is-active img" "css_element" should contain "Blue background"
    And "Previous slide" "button" should exist in the ".block_slxdslider" "css_element"
    And "Next slide" "button" should exist in the ".block_slxdslider" "css_element"
    And "Stop automatic slide show" "button" should exist in the ".block_slxdslider" "css_element"
    And "Slide 1" "button" should exist in the ".block_slxdslider" "css_element"
    And "Slide 2" "button" should exist in the ".block_slxdslider" "css_element"
    And the "aria-label" attribute of ".block_slxdslider .slxdslider-slide.is-active" "css_element" should contain "1 of 2"
    And the ".block_slxdslider" "css_element" should meet accessibility standards with "wcag21aa" extra tests
    # Arrow keys move between slides from the indicators, keeping the focus on them.
    And I set the focus on the "Slide 1" "button"
    And I press the right key
    And the "aria-current" attribute of "Slide 2" "button" should contain "true"
    And the focused element is "Slide 2" "button"
    And the "aria-label" attribute of ".block_slxdslider .slxdslider-slide.is-active" "css_element" should contain "2 of 2"
    And the "aria-live" attribute of ".block_slxdslider .slxdslider-slides" "css_element" should contain "polite"
    And I press the home key
    And the "aria-current" attribute of "Slide 1" "button" should contain "true"
    # Enter on the arrows and on the pause button.
    And I set the focus on the "Next slide" "button"
    And I press enter
    And the "aria-current" attribute of "Slide 2" "button" should contain "true"
    And I set the focus on the "Stop automatic slide show" "button"
    And I press enter
    And "Start automatic slide show" "button" should exist in the ".block_slxdslider" "css_element"
    And I press tab
    And the focused element is "Previous slide" "button"

  Scenario: An image needs an alternative text unless it is decorative
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    And I add the "Slider" block
    And I configure the "block_slxdslider" block
    And I upload "blocks/slxdslider/tests/fixtures/slide.png" file to "Image" filemanager
    And I set the field "config_slidetitle[0]" to "First slide"
    When I press "Save changes"
    Then I should see "Enter an alternative text or mark the image as decorative."
    And I set the field "config_slidedecorative[0]" to "1"
    And I press "Save changes"
    And I should see "First slide" in the ".block_slxdslider" "css_element"
