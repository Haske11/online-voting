<?php
include 'db.php';

// =============================
// SSC DATA
// =============================
$ssc_positions = [
    'President', 'VP of External Affairs', 'VP of Internal Affairs',
    'Secretary', 'Treasurer', 'Auditor', 'Senator'
];

$ssc_data = [];
foreach ($ssc_positions as $position) {
    $query = $conn->query("SELECT given_name, last_name, votes, course, year, section, student_organization 
                       FROM candidates 
                       WHERE position = '$position'
                       AND student_organization = 'SSC'
                       ORDER BY votes DESC");

    $details = [];
    while ($row = $query->fetch_assoc()) {
        $details[] = [
            'name' => $row['given_name'] . ' ' . $row['last_name'],
            'votes' => $row['votes'],
            'course' => $row['course'],
            'year' => $row['year'],
            'section' => $row['section'],
            'party' => $row['student_organization']
        ];
    }

    $ssc_data[$position] = $details;
}

// =============================
// SCP DATA (With Course Filters)
// =============================
$course_groups = [
    'ACT/BSCS' => ['ACT', 'BSCS'],
    'BEED/BSED' => ['BEED', 'BSEDENG', 'BSEDFIL', 'BSEDSS', 'BSEDMAT'],
    'BSCRIM/BSISM' => ['BSCRIM', 'BSISM'],
    'BSBAFM/BSA' => ['BSBAFM', 'BSA'],
    'BSN' => ['BSN'],
    'BSHM' => ['BSHM']
];

$scp_positions = [
    'Governor', 'Vice Governor', 'Secretary',
    'Treasurer', 'Auditor', 'Business Manager',
    'Public Relation Officer', 'Sergeant at Arms'
];

// Define the desired SCP position order
$scp_order = [
    'Governor', 
    'Vice Governor', 
    'Secretary',
    'Treasurer',
    'Auditor',
    'Business Manager',
    'Public Relation Officer',
    'Sergeant at Arms'
];

$scp_data = [];

foreach ($course_groups as $group => $courses) {
    $course_list = "'" . implode("','", $courses) . "'";

    $query = $conn->query("SELECT position, given_name, last_name, votes, course, year, section, student_organization 
                           FROM candidates 
                           WHERE course IN ($course_list)
                           AND student_organization = 'SCP'
                           ORDER BY position, votes DESC");

    while ($row = $query->fetch_assoc()) {
        $position = $row['position'];
         // ✅ Correctly assign position from fetched data
        $scp_data[$group][$position][] = [
            'name' => $row['given_name'] . ' ' . $row['last_name'],
            'votes' => $row['votes'],
            'course' => $row['course'],
            'year' => $row['year'],
            'section' => $row['section'],
            'party' => $row['student_organization']
        ];

    }
}



?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Voting Results Graph</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f2f5;
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .btn-container, .course-btn-container {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .btn, .course-btn {
            background: #1e3c72;
            color: #fff;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn.active, .course-btn.active {
            background: #2a5298;
        }

        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            width: 80%;
        }

        .graph-container {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .position-title {
            text-align: center;
            font-weight: bold;
            font-size: 18px;
            color: #1e3c72;
            margin-bottom: 10px;
        }

        .print-btn {
            margin-top: 20px;
            background: #1e3c72;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }

        .print-btn:hover {
            background: #2a5298;
        }

        canvas {
            max-height: 600px;
        }

        .hidden {
            display: none;
        }

        @media print {
            .no-print {
                display: none !important; /* Hide Print Button */
            }

            #print-header {
                display: block !important;
                text-align: center;
                margin-bottom: 20px;
            }

            canvas {
                max-height: 100% !important;
                width: 100% !important;
                height: auto !important;
            }

            .graph-container {
                break-inside: avoid;
                page-break-inside: avoid;
                position: relative; /* Ensure proper layering */
            }

            /* Watermark Styling */
            .watermark {
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                font-size: 100px;
                color: rgba(0, 0, 0, 0.15); /* Slightly darker for visibility */
                font-weight: bold;
                text-transform: uppercase;
                z-index: 999;  /* Ensures it appears on top */
                pointer-events: none; /* Prevent interaction */
                user-select: none; /* Prevent text selection */
                opacity: 0.3; /* Adjust for visibility */
            }
        }

        @media print {
            #official-header,
            #signature-section {
                display: flex !important;
            }

            .no-print {
                display: none !important;
            }
        }

        @media screen {
            #official-header,
            #signature-section {
                display: none !important;
            }
        }

    </style>
</head>
<body>
<!-- Header for Official Results -->
<div id="official-header" class="hidden" style="display: flex; align-items: center; justify-content: center; gap: 15px;">
    <img src="image/CHCCI_logo.png" alt="School Logo" style="width: 70px; height: auto;">
    <div style="text-align: left;">
        <h2 style="margin: 0;">Official Election Results</h2>
        <p style="margin: 0;">Concepcion Holy Cross College - Student Election</p>
        <p style="margin: 0;">Date: <span id="print-date"></span></p>
    </div>
</div>

<!-- Signature Section -->
<div id="signature-section" class="hidden">
    <div style="display: flex; justify-content: space-between; margin-top: 40px; gap: 100px;">
        <div style="text-align: center; flex: 1;">
            <p>_________________________</p>
            <p>Election Committee Chairperson</p>
        </div>
        <div style="text-align: center; flex: 1;">
            <p>_________________________</p>
            <p>School Principal / Administrator</p>
        </div>
    </div>
</div>

<div class="watermark">MIS OFFICE</div>
    <h2 class="no-print">📊 Voting Results</h2>

    <div id="print-header" class="hidden">
        <h2 id="print-title"></h2>
    </div>

    <!-- Toggle Buttons -->
    <div class="btn-container">
        <button class="btn active no-print" id="btn-ssc" onclick="showResults('ssc')">SSC Results</button>
        <button class="btn no-print" id="btn-scp" onclick="showResults('scp')">SCP Results</button>
    </div>

    <script>
        function showResults(type) {
            document.getElementById('ssc-results').classList.toggle('hidden', type !== 'ssc');
            document.getElementById('course-filters').classList.toggle('hidden', type !== 'scp');

            // 🚨 NEW: Hide all SCP graphs by default
            document.querySelectorAll('.course-results').forEach(div => div.classList.add('hidden'));

            // Show all SCP course results only when a course is selected
            if (type === 'scp') {
                document.querySelectorAll('.course-btn').forEach(btn => btn.classList.remove('active'));
            }
        }

    </script>

    <!-- SCP Course Filter Buttons (Hidden by Default) -->
    <div class="course-btn-container hidden" id="course-filters">
        <?php foreach ($course_groups as $group => $courses): ?>
            <button class="course-btn no-print" onclick="showCourse('<?= strtolower(str_replace('/', '_', $group)) ?>')">
                <?= htmlspecialchars($group) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- SSC Results -->
    <div class="grid-container" id="ssc-results">
        <?php foreach ($ssc_data as $position => $data): ?>
            <div class="graph-container">
                <div class="position-title"><?= htmlspecialchars($position) ?></div>
                <canvas id="<?= strtolower(str_replace(' ', '_', $position)) ?>"></canvas>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- SCP Results -->
    <?php foreach ($scp_data as $group => $positions): ?>
        <div class="grid-container hidden course-results" id="<?= strtolower(str_replace('/', '_', $group)) ?>">
            <?php foreach ($positions as $position => $data): ?>
                <div class="graph-container">
                    <div class="position-title"><?= htmlspecialchars($position) ?></div>
                    <canvas id="scp_<?= strtolower(str_replace(' ', '_', $group . '_' . $position)) ?>"></canvas>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <button class="print-btn no-print" onclick="prepareForPrint()">🖨️ Print Results</button>

    <script>
        function prepareForPrint() {
            // Detect the active results type
            const isSSC = !document.getElementById('ssc-results').classList.contains('hidden');
            const activeCourse = document.querySelector('.course-btn.active');

            // Set header content
            const headerTitle = isSSC 
                ? "Supreme Student Council (SSC) Results" 
                : `Student Council Position (SCP) Results - ${activeCourse ? activeCourse.innerText : 'All Courses'}`;

            document.getElementById('print-title').innerText = headerTitle;
            document.getElementById('print-header').classList.remove('hidden');

            // Add Official Header and Signature Section
            document.getElementById('official-header').classList.remove('hidden');
            document.getElementById('signature-section').classList.remove('hidden');

            // Add Current Date
            const currentDate = new Date().toLocaleDateString('en-PH', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            document.getElementById('print-date').innerText = currentDate;

            // Chart.js resize logic
            Object.values(Chart.instances).forEach(instance => {
                instance.resize();
            });

            // Delay ensures charts fully render before printing
            setTimeout(() => {
                window.print();
            }, 500);
        }
    </script>

    <script>
        function createChart(canvasId, labels, votes, details, group) {
    const colors = {
        'ACT/BSCS': '#1E3C72',
        'BEED/BSED': '#8A2BE2',
        'BSCRIM/BSISM': '#DC143C',
        'BSBAFM/BSA': '#228B22',
        'BSN': '#008080',
        'BSHM': '#FFA500'
    };

    const backgroundColor = colors[group] || '#1e3c72';

    Chart.register(ChartDataLabels); // ✅ Register the plugin

    new Chart(document.getElementById(canvasId).getContext('2d'), {
        type: 'bar',
        data: {
            labels: labels.map((label, index) =>
                `${label} | ${details[index].course} - ${details[index].year}`
            ),
            datasets: [{
                label: 'Votes',
                data: votes,
                backgroundColor: backgroundColor
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: {
                datalabels: {
                    color: '#fff',
                    anchor: 'center',
                    align: 'center',
                    font: {
                        weight: 'bold',
                        size: 14
                    },
                    formatter: (value) => `${value} votes`
                },
                tooltip: {
                    callbacks: {
                        label: function (tooltipItem) {
                            const detail = details[tooltipItem.dataIndex];
                            return `${tooltipItem.raw} votes | ${detail.course} - ${detail.year} - ${detail.section}`;
                        }
                    }
                }
            }
        },
        plugins: [ChartDataLabels] // ✅ Activate the plugin
    });
}


    <?php foreach ($ssc_data as $position => $data): ?>
        createChart('<?= strtolower(str_replace(' ', '_', $position)) ?>',
            <?= json_encode(array_column($data, 'name')) ?>,
            <?= json_encode(array_column($data, 'votes')) ?>,
            <?= json_encode(array_map(function($item) {
                return [
                    'course' => $item['course'],
                    'year' => $item['year'],
                    'section' => $item['section']
                ];
            }, $data)) ?>
        );
    <?php endforeach; ?>

    <?php foreach ($scp_data as $group => $positions): ?>
        <?php foreach ($positions as $position => $data): ?>
            createChart('scp_<?= strtolower(str_replace(' ', '_', $group . '_' . $position)) ?>',
                <?= json_encode(array_column($data, 'name')) ?>,
                <?= json_encode(array_column($data, 'votes')) ?>,
                <?= json_encode(array_map(function($item) {
                    return [
                        'course' => $item['course'],
                        'year' => $item['year'],
                        'section' => $item['section']
                    ];
                }, $data)) ?>,
                '<?= $group ?>'  // Pass the group for color assignment
            );
        <?php endforeach; ?>
    <?php endforeach; ?>
</script>


    <script>
        function showCourse(group) {
            // Hide all SCP course sections first
            document.querySelectorAll('.course-results').forEach(div => div.classList.add('hidden'));
            
            // Show the selected SCP course section
            document.getElementById(group).classList.remove('hidden');

            // Highlight the active course button
            document.querySelectorAll('.course-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelector(`[onclick="showCourse('${group}')"]`).classList.add('active');
        }

    </script>
</body>
</html>
