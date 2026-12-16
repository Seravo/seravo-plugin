*** Settings ***
Documentation       Shared keywords and variables for the Seravo Plugin Robot tests.

Library             SeleniumLibrary    timeout=15s


*** Variables ***
# Given on the command line by tests/ci/seravo-ci
${HOME_URL}             https://wordpress.local
${WP_USERNAME}          robot
${WP_PASSWORD}          ${EMPTY}
${ADMIN_URL}            ${HOME_URL}/wp-admin
${PHP_ERROR_LOG}        /data/log/php-error.log


*** Keywords ***
Log In To WP Admin
    [Documentation]    Open a headless Chrome and log in through wp-login.php.
    ${options}=    Set Variable    add_argument("--no-sandbox");add_argument("--ignore-certificate-errors");add_argument("--window-size=1400,1000")
    Open Browser    ${HOME_URL}/wp-login.php    headlesschrome    options=${options}
    Input Text    id:user_login    ${WP_USERNAME}
    Input Password    id:user_pass    ${WP_PASSWORD}
    Click Button    id:wp-submit
    Wait Until Page Contains Element    id:wpadminbar
    [Teardown]    Run Keyword If    '${KEYWORD_STATUS}' == 'FAIL'    Log Page To Console

Log Page To Console
    [Documentation]    Print where the browser is, as the report with screenshots may not be at hand in CI.
    ${location}=    Get Location
    ${title}=    Get Title
    Log To Console    \nThe browser is at ${location} (${title})

Tool Page Should Render
    [Documentation]    Open a Seravo tool page and check that it has postboxes and no PHP errors.
    [Arguments]    ${page}
    Go To    ${ADMIN_URL}/tools.php?page=${page}
    Wait Until Page Contains Element    css:.seravo-postbox
    Page Should Not Contain    Fatal error
    Page Should Not Contain    There has been a critical error
