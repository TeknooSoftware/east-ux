Feature: Desktop icons built from the menu generators of the application
  As a developer of an East application
  I want the desktop to render the icons built by the menu generators tagged "teknoo.east.ux.menu.generator" for the desktop location
  So that the entries of the application are also icons, opening the same windows as the menu bar

  Background:
    Given a Symfony application with East UX

  Scenario: Without user, the desktop has no icon
    When I open the page "/home"
    Then the response status must be 200
    And the desktop must show the icons ""

  Scenario: The icons of a user, in the order of the sections
    Given I am authenticated as "user"
    When I open the page "/home"
    Then the response status must be 200
    And the desktop must show the icons "All items (/items/), New item (/items/new)"

  Scenario: The desktop does not change the menu bar
    Given I am authenticated as "user"
    When I open the page "/home"
    Then the response status must be 200
    And the menu bar must show on the left the sections "Home section, Content"
    And the menu bar must show on the right the sections "User <Tester>, Theme"
    And the section "Content" of the menu bar must contain the entries "All items (/items/), New item (/items/new)"

  Scenario: The icons depend on the roles of the user
    Given I am authenticated as "admin"
    When I open the page "/home"
    Then the response status must be 200
    And the desktop must show the icons "All items (/items/), New item (/items/new), New item (admin) (/admin/items/new)"

  Scenario: The icons opening a window carry the loader of the window and keep their link
    Given I am authenticated as "user"
    When I open the page "/home"
    Then the response status must be 200
    And the icon "All items" of the desktop must open a "ListWindow" window titled "All items"
    And the icon "New item" of the desktop must open a "FormWindow" window titled "New item"

  Scenario: The desktop carries the leave confirmation of the menu bar
    Given I am authenticated as "user"
    When I open the page "/home"
    Then the response status must be 200
    And the desktop must carry the confirmation of the modal of the menu bar before leaving the page

  Scenario: An icon of the desktop opens its list window through the component renderer
    Given I am authenticated as "user"
    And 7 items in the application
    When I open the page "/home"
    And the component renderer is asked for the window of the icon "All items" of the desktop
    Then the response status must be 200
    And the list window "items" must be hidden and floating
    And the "ListWindow" must be re-rendered by the route "/items/"
    When the list window is opened
    Then the response status must be 200
    And the list window "items" must be shown and floating
    And the list window must show the items "Item 1, Item 2, Item 3, Item 4, Item 5"
    And the list window "items" must be titled "All items"

  Scenario: An icon of the desktop opens its form window through the component renderer
    Given I am authenticated as "user"
    When I open the page "/home"
    And the component renderer is asked for the window of the icon "New item" of the desktop
    Then the response status must be 200
    And the form window "menu-new-item" must be hidden and without form
    And the "FormWindow" must be re-rendered by the route "/items/new"
