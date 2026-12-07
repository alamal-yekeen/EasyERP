<?php
// initialize the functions
// require_once 'controller/functions.php';

// $username= 'ridwan00965@gmail.com';
// if (is_valid_email($username)) {
    
// }else{

// }


// tools/create_admin.php  → run once via CLI, then delete


// $email = 'admin@email.com';
// $pass  = 'password123';   // ← change before running, delete after
// $name  = 'Ridwan';

// $hash = password_hash($pass, PASSWORD_DEFAULT);
// $conn->prepare(
//     "INSERT INTO users (email, password_hash, full_name) VALUES (?, ?, ?)"
// )->execute([$email, $hash, $name]);

// echo "Created user id " . $conn->lastInsertId() . PHP_EOL;


/**
 * tools/seed_users.php
 *
 * Inserts 3 test users with hashed passwords.
 * Run from CLI:  php tools/seed_users.php
 * Then delete this file.
 */
// declare(strict_types=1);

// include "common/connectserver.php";

// if (PHP_SAPI !== 'cli') {
//     http_response_code(403);
//     exit("This script must be run from the CLI.\n");
// }












// $users = [
//     [
//         'email'     => 'user1@email.com',
//         'password'  => 'Password',
//         'full_name' => 'Alice Johnson',
//         'is_active' => 1,
//         'staffid'   => 'S001',
//     ],
//     [
//         'email'     => 'user2@email.com',
//         'password'  => 'Password',
//         'full_name' => 'Bob Mensah',
//         'is_active' => 1,
//         'staffid'   => 'S002',
//     ],
//     [
//         'email'     => 'carol@email.com',
//         'password'  => 'Password',
//         'full_name' => 'Carol Adeyemi',
//         'is_active' => 1,
//         'staffid'   => 'S003',
//     ],
// ];


// $sql = "INSERT INTO users (email, password_hash, full_name, is_active)
//         VALUES (:email, :password_hash, :full_name, :is_active)";

// $stmt = $conn->prepare($sql);

// foreach ($users as $u) {
//     // Idempotency: skip if email already exists
//     $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
//     $check->execute([$u['email']]);
//     if ($check->fetch()) {
//         echo "SKIP  {$u['email']} (already exists)\n";
//         continue;
//     }

//     $stmt->execute([
//         ':email'         => $u['email'],
//         ':password_hash' => password_hash($u['password'], PASSWORD_DEFAULT),
//         ':full_name'     => $u['full_name'],
//         ':is_active'     => $u['is_active'],
//     ]);

//     $id = $conn->lastInsertId();
//     echo "OK    id={$id}  {$u['email']}  (password: {$u['password']})\n";
// }

// echo "\nDone. Delete tools/seed_users.php now.\n";














// /* ──────────────────────────────────────────────────────────
//  * 1. DEPARTMENTS
//  * ────────────────────────────────────────────────────────── */
// $departments = [
//     [
//         'DepartmentCode' => 'FIN',
//         'DepartmentName' => 'Finance',
//         'Description'    => 'Finance, accounting and treasury',
//         'Status'         => 1,
//     ],
//     [
//         'DepartmentCode' => 'HR',
//         'DepartmentName' => 'Human Resources',
//         'Description'    => 'Staffing, payroll and welfare',
//         'Status'         => 1,
//     ],
//     [
//         'DepartmentCode' => 'OPS',
//         'DepartmentName' => 'Operations',
//         'Description'    => 'Day-to-day operational delivery',
//         'Status'         => 1,
//     ],
//     [
//         'DepartmentCode' => 'ADMIN',
//         'DepartmentName' => 'Administration',
//         'Description'    => 'System administration and support',
//         'Status'         => 1,
//     ],
// ];

// echo "── Seeding departments ──\n";
// $deptInsert = $conn->prepare(
//     "INSERT INTO departments (DepartmentCode, DepartmentName, Description, Status)
//      VALUES (:code, :name, :descr, :status)"
// );
// $deptCheck = $conn->prepare("SELECT Id FROM departments WHERE DepartmentCode = ? LIMIT 1");

// foreach ($departments as $d) {
//     $deptCheck->execute([$d['DepartmentCode']]);
//     if ($deptCheck->fetch()) {
//         echo "SKIP  department {$d['DepartmentCode']} (already exists)\n";
//         continue;
//     }
//     $deptInsert->execute([
//         ':code'   => $d['DepartmentCode'],
//         ':name'   => $d['DepartmentName'],
//         ':descr'  => $d['Description'],
//         ':status' => $d['Status'],
//     ]);
//     echo "OK    department {$d['DepartmentCode']} — {$d['DepartmentName']}\n";
// }

// /* ──────────────────────────────────────────────────────────
//  * 2. ADDITIONAL TEST STAFF (so each department has 2+ members)
//  *
//  *    Existing staff already in the system:
//  *      admin    Ridwan
//  *      emp001   Alic
//  *      user2    Bob Mensah
//  *      user3    Carol Adeyemi
//  *
//  *    We only add staff for departments that need a second member.
//  * ────────────────────────────────────────────────────────── */
// $newStaff = [
//     [
//         'staffid'   => 'user4',
//         'email'     => 'david.okafor@finaq.test',
//         'password'  => 'Password',
//         'full_name' => 'David Okafor',
//         'is_active' => 1,
//     ],
//     [
//         'staffid'   => 'user5',
//         'email'     => 'grace.adebayo@finaq.test',
//         'password'  => 'Password',
//         'full_name' => 'Grace Adebayo',
//         'is_active' => 1,
//     ],
//     [
//         'staffid'   => 'user6',
//         'email'     => 'henry.adeleke@finaq.test',
//         'password'  => 'Password',
//         'full_name' => 'Henry Adeleke',
//         'is_active' => 1,
//     ],
//     [
//         'staffid'   => 'user7',
//         'email'     => 'irene.bello@finaq.test',
//         'password'  => 'Password',
//         'full_name' => 'Irene Bello',
//         'is_active' => 1,
//     ],
// ];

// echo "\n── Adding extra test staff ──\n";
// $userCheck = $conn->prepare("SELECT id FROM users WHERE staffid = ? LIMIT 1");
// $userInsert = $conn->prepare(
//     "INSERT INTO users (staffid, email, password_hash, full_name, is_active)
//      VALUES (:staffid, :email, :hash, :name, :active)"
// );

// foreach ($newStaff as $u) {
//     $userCheck->execute([$u['staffid']]);
//     if ($userCheck->fetch()) {
//         echo "SKIP  user {$u['staffid']} (already exists)\n";
//         continue;
//     }
//     $userInsert->execute([
//         ':staffid' => $u['staffid'],
//         ':email'   => $u['email'],
//         ':hash'    => password_hash($u['password'], PASSWORD_DEFAULT),
//         ':name'    => $u['full_name'],
//         ':active'  => $u['is_active'],
//     ]);
//     echo "OK    user {$u['staffid']} — {$u['full_name']} ({$u['email']})\n";
// }

// /* ──────────────────────────────────────────────────────────
//  * 3. STAFF → DEPARTMENT MAPPINGS
//  *
//  *    Distribution plan (each dept has at least 2 members):
//  *      FIN   : admin (Ridwan) + user4 (David)
//  *      HR    : emp001 (Alic) + user5 (Grace)
//  *      OPS   : user2 (Bob)   + user6 (Henry)
//  *      ADMIN : user3 (Carol) + user7 (Irene)
//  * ────────────────────────────────────────────────────────── */
// $mappings = [
//     ['staffid' => 'admin',  'DepartmentCode' => 'FIN'],
//     ['staffid' => 'user4',  'DepartmentCode' => 'FIN'],

//     ['staffid' => 'emp001', 'DepartmentCode' => 'HR'],
//     ['staffid' => 'user5',  'DepartmentCode' => 'HR'],

//     ['staffid' => 'user2',  'DepartmentCode' => 'OPS'],
//     ['staffid' => 'user6',  'DepartmentCode' => 'OPS'],

//     ['staffid' => 'user3',  'DepartmentCode' => 'ADMIN'],
//     ['staffid' => 'user7',  'DepartmentCode' => 'ADMIN'],
// ];

// echo "\n── Mapping staff to departments ──\n";
// $mapCheck = $conn->prepare("SELECT id FROM staff_departments WHERE staffid = ? LIMIT 1");
// $mapInsert = $conn->prepare(
//     "INSERT INTO staff_departments (staffid, DepartmentCode, is_primary)
//      VALUES (?, ?, 1)"
// );

// foreach ($mappings as $m) {
//     $mapCheck->execute([$m['staffid']]);
//     if ($mapCheck->fetch()) {
//         echo "SKIP  {$m['staffid']} already mapped to a department\n";
//         continue;
//     }
//     $mapInsert->execute([$m['staffid'], $m['DepartmentCode']]);
//     echo "OK    {$m['staffid']} → {$m['DepartmentCode']}\n";
// }

// /* ──────────────────────────────────────────────────────────
//  * 4. ROLE ASSIGNMENTS
//  *
//  *    Login personas you can now test with:
//  *      admin  / Password → SUPERVISOR + HEAD (full access in Finance)
//  *      emp001 / Password → EMPLOYEE (HR)
//  *      user2  / Password → SUPERVISOR (Operations)
//  *      user3  / Password → HEAD (Administration)
//  *      user4  / Password → EMPLOYEE (Finance, under admin)
//  *      user5  / Password → EMPLOYEE (HR, under emp001)
//  *      user6  / Password → EMPLOYEE (Operations, under user2)
//  *      user7  / Password → EMPLOYEE (Administration, under user3)
//  *
//  *    admin also gets ADMIN role so the Admin-only task config
//  *    pages (categories/priorities) show in the sidebar.
//  * ────────────────────────────────────────────────────────── */
// $roleAssignments = [
//     ['staffid' => 'admin',  'rolecode' => 'HEAD'],
//     ['staffid' => 'admin',  'rolecode' => 'ADMIN'],

//     ['staffid' => 'user2',  'rolecode' => 'SUPERVISOR'],
//     ['staffid' => 'user3',  'rolecode' => 'HEAD'],

//     ['staffid' => 'emp001', 'rolecode' => 'EMPLOYEE'],
//     ['staffid' => 'user4',  'rolecode' => 'EMPLOYEE'],
//     ['staffid' => 'user5',  'rolecode' => 'EMPLOYEE'],
//     ['staffid' => 'user6',  'rolecode' => 'EMPLOYEE'],
//     ['staffid' => 'user7',  'rolecode' => 'EMPLOYEE'],
// ];

// echo "\n── Assigning roles ──\n";
// $roleCheck = $conn->prepare(
//     "SELECT id FROM roletousermapping WHERE staffid = ? AND rolecode = ? LIMIT 1"
// );
// $roleInsert = $conn->prepare(
//     "INSERT INTO roletousermapping (rolecode, staffid) VALUES (?, ?)"
// );

// foreach ($roleAssignments as $r) {
//     // Confirm the rolecode exists in roledefinition first
//     $roleExists = $conn->prepare("SELECT 1 FROM roledefinition WHERE rolecode = ? LIMIT 1");
//     $roleExists->execute([$r['rolecode']]);
//     if (!$roleExists->fetchColumn()) {
//         echo "WARN  rolecode {$r['rolecode']} not in roledefinition — skipping {$r['staffid']}\n";
//         continue;
//     }

//     $roleCheck->execute([$r['staffid'], $r['rolecode']]);
//     if ($roleCheck->fetch()) {
//         echo "SKIP  {$r['staffid']} already has {$r['rolecode']}\n";
//         continue;
//     }
//     $roleInsert->execute([$r['rolecode'], $r['staffid']]);
//     echo "OK    {$r['staffid']} → {$r['rolecode']}\n";
// }

// /* ──────────────────────────────────────────────────────────
//  * 5. SUMMARY
//  * ────────────────────────────────────────────────────────── */
// echo "\n── Summary ──\n";
// $summary = $conn->query(
//     "SELECT d.DepartmentCode, d.DepartmentName,
//             GROUP_CONCAT(sd.staffid ORDER BY sd.staffid SEPARATOR ', ') AS members
//      FROM departments d
//      LEFT JOIN staff_departments sd ON sd.DepartmentCode = d.DepartmentCode
//      GROUP BY d.DepartmentCode, d.DepartmentName
//      ORDER BY d.DepartmentCode"
// )->fetchAll(PDO::FETCH_ASSOC);

// foreach ($summary as $s) {
//     printf(
//         "  %-6s %-20s  →  %s\n",
//         $s['DepartmentCode'],
//         $s['DepartmentName'],
//         $s['members'] ?: '(no members)'
//     );
// }

// echo "\n── Login credentials ──\n";
// echo "  admin   / Password   (HEAD + ADMIN, Finance)\n";
// echo "  emp001  / Password   (EMPLOYEE, HR)\n";
// echo "  user2   / Password   (SUPERVISOR, Operations)\n";
// echo "  user3   / Password   (HEAD, Administration)\n";
// echo "  user4   / Password   (EMPLOYEE, Finance)\n";
// echo "  user5   / Password   (EMPLOYEE, HR)\n";
// echo "  user6   / Password   (EMPLOYEE, Operations)\n";
// echo "  user7   / Password   (EMPLOYEE, Administration)\n";

// echo "\nDone. Delete tools/seed_departments.php now.\n";








/**
 * tools/seed_task_categories.php
 *
 * Seeds lookup tables for the Task Management module:
 *   - task_categories   (what kind of work)
 *   - task_priorities   (how urgent)
 *
 * Idempotent — safe to run multiple times. Skips rows that already exist.
 *
 * Run from CLI:  php tools/seed_task_categories.php
 * Then delete this file.
 */


/* ──────────────────────────────────────────────────────────
 * 1. TASK CATEGORIES
 *    Each category has:
 *      CategoryCode  short stable key
 *      CategoryName  display label
 *      Description   longer explanation (tooltip / admin UI)
 *      Icon          Font Awesome class (without fa-solid/fa-regular prefix;
 *                    the frontend uses `fa-solid <Icon>`)
 *      Status        1 = active
 * ────────────────────────────────────────────────────────── */
$categories = [
    [
        'CategoryCode' => 'GENERAL',
        'CategoryName' => 'General',
        'Description'  => 'General administrative assignments',
        'Icon'         => 'fa-clipboard-list',
        'Status'       => 1,
    ],
    [
        'CategoryCode' => 'ADMIN',
        'CategoryName' => 'Administrative',
        'Description'  => 'Routine administrative work (filings, forms, records)',
        'Icon'         => 'fa-folder-open',
        'Status'       => 1,
    ],
    [
        'CategoryCode' => 'REPORTING',
        'CategoryName' => 'Reporting',
        'Description'  => 'Data collection, analysis and report preparation',
        'Icon'         => 'fa-chart-column',
        'Status'       => 1,
    ],
    [
        'CategoryCode' => 'DOCUMENTATION',
        'CategoryName' => 'Documentation',
        'Description'  => 'Writing, updating and archiving documents',
        'Icon'         => 'fa-file-lines',
        'Status'       => 1,
    ],
    [
        'CategoryCode' => 'OPERATIONS',
        'CategoryName' => 'Operational Support',
        'Description'  => 'Day-to-day operational assistance and logistics',
        'Icon'         => 'fa-gears',
        'Status'       => 1,
    ],
    [
        'CategoryCode' => 'COMPLIANCE',
        'CategoryName' => 'Compliance',
        'Description'  => 'Regulatory, audit and policy compliance activities',
        'Icon'         => 'fa-shield-halved',
        'Status'       => 1,
    ],
    [
        'CategoryCode' => 'REVIEW',
        'CategoryName' => 'Review',
        'Description'  => 'Periodic reviews, assessments and checks',
        'Icon'         => 'fa-magnifying-glass',
        'Status'       => 1,
    ],
    [
        'CategoryCode' => 'TRAINING',
        'CategoryName' => 'Training',
        'Description'  => 'Staff training, workshops and knowledge sharing',
        'Icon'         => 'fa-graduation-cap',
        'Status'       => 1,
    ],
];

echo "── Seeding task_categories ──\n";
$catCheck = $conn->prepare(
    "SELECT Id FROM task_categories WHERE CategoryCode = ? LIMIT 1"
);
$catInsert = $conn->prepare(
    "INSERT INTO task_categories (CategoryCode, CategoryName, Description, Icon, Status)
     VALUES (:code, :name, :descr, :icon, :status)"
);

foreach ($categories as $c) {
    $catCheck->execute([$c['CategoryCode']]);
    if ($catCheck->fetch()) {
        echo "SKIP  {$c['CategoryCode']} (already exists)\n";
        continue;
    }
    $catInsert->execute([
        ':code'   => $c['CategoryCode'],
        ':name'   => $c['CategoryName'],
        ':descr'  => $c['Description'],
        ':icon'   => $c['Icon'],
        ':status' => $c['Status'],
    ]);
    echo "OK    {$c['CategoryCode']} — {$c['CategoryName']}\n";
}

/* ──────────────────────────────────────────────────────────
 * 2. TASK PRIORITIES
 *    (idempotent — skips existing priority codes)
 * ────────────────────────────────────────────────────────── */
$priorities = [
    ['PriorityCode' => 'LOW',      'PriorityName' => 'Low',      'SortOrder' => 1, 'Colour' => '#94a3b8', 'Status' => 1],
    ['PriorityCode' => 'NORMAL',   'PriorityName' => 'Normal',   'SortOrder' => 2, 'Colour' => '#3b82f6', 'Status' => 1],
    ['PriorityCode' => 'HIGH',     'PriorityName' => 'High',     'SortOrder' => 3, 'Colour' => '#f59e0b', 'Status' => 1],
    ['PriorityCode' => 'CRITICAL', 'PriorityName' => 'Critical', 'SortOrder' => 4, 'Colour' => '#dc2626', 'Status' => 1],
];

echo "\n── Seeding task_priorities ──\n";
$prioCheck = $conn->prepare(
    "SELECT Id FROM task_priorities WHERE PriorityCode = ? LIMIT 1"
);
$prioInsert = $conn->prepare(
    "INSERT INTO task_priorities (PriorityCode, PriorityName, SortOrder, Colour, Status)
     VALUES (:code, :name, :sort, :colour, :status)"
);

foreach ($priorities as $p) {
    $prioCheck->execute([$p['PriorityCode']]);
    if ($prioCheck->fetch()) {
        echo "SKIP  {$p['PriorityCode']} (already exists)\n";
        continue;
    }
    $prioInsert->execute([
        ':code'   => $p['PriorityCode'],
        ':name'   => $p['PriorityName'],
        ':sort'   => $p['SortOrder'],
        ':colour' => $p['Colour'],
        ':status' => $p['Status'],
    ]);
    echo "OK    {$p['PriorityCode']} — {$p['PriorityName']}\n";
}

/* ──────────────────────────────────────────────────────────
 * 3. SUMMARY
 * ────────────────────────────────────────────────────────── */
echo "\n── Summary ──\n";
$cats = $conn->query(
    "SELECT CategoryCode, CategoryName, Status FROM task_categories ORDER BY CategoryCode"
)->fetchAll(PDO::FETCH_ASSOC);
echo "Categories (" . count($cats) . "):\n";
foreach ($cats as $c) {
    printf("  %-15s %-25s %s\n",
        $c['CategoryCode'], $c['CategoryName'],
        $c['Status'] ? 'active' : 'inactive');
}

$prios = $conn->query(
    "SELECT PriorityCode, PriorityName, SortOrder FROM task_priorities ORDER BY SortOrder"
)->fetchAll(PDO::FETCH_ASSOC);
echo "\nPriorities (" . count($prios) . "):\n";
foreach ($prios as $p) {
    printf("  %-10s %-10s (order %d)\n",
        $p['PriorityCode'], $p['PriorityName'], $p['SortOrder']);
}

echo "\nDone. Delete tools/seed_task_categories.php now.\n";