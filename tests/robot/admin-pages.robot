*** Settings ***
Documentation       Smoke and regression tests for the Seravo Plugin tool pages in WP Admin.
...
...                 Run inside the seravo/wordpress:ci image, see docs/features/acceptance-tests.md.

Library             OperatingSystem
Library             String
Resource            resources.resource

Suite Setup         Log In To WP Admin
Suite Teardown      Close All Browsers
Test Teardown       Run Keyword If Test Failed    Log Page To Console


*** Test Cases ***
Tool Pages Render Postboxes
    [Documentation]    Every tool page available in development opens and shows its postboxes.
    [Template]    Tool Page Should Render
    site_status_page
    upkeep_page
    database_page
    backups_page
    security_page
    logs_page

Speed Test Target Is Not Rendered As HTML
    [Documentation]    Regression: speed_test_target was printed into the input value unescaped.
    ${payload}=    Set Variable    "><img id="xss-probe" src="x">
    Go To    ${ADMIN_URL}/tools.php?page=site_status_page&speed_test_target=%22%3E%3Cimg%20id%3D%22xss-probe%22%20src%3D%22x%22%3E
    Wait Until Page Contains Element    id:speed-test-url
    Page Should Not Contain Element    id:xss-probe
    Element Attribute Value Should Be    id:speed-test-url    value    ${payload}

Plugin Code Logs No PHP Errors
    [Documentation]    Nothing in the plugin produced PHP errors, warnings or notices while the tests ran.
    ...                Keep this test last in the suite so that it covers the others.
    ${log}=    Get File    ${PHP_ERROR_LOG}
    ${errors}=    Get Lines Matching Regexp    ${log}
    ...    PHP (Fatal error|Parse error|Warning|Notice|Deprecated): .* in \\S*/mu-plugins/seravo-plugin/
    ...    partial_match=True
    Should Be Empty    ${errors}
