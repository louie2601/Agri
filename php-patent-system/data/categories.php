
<?php
return [
    // Top-level IP right types
    'ip_right_types' => [
        'Patent',
        'Utility Model',
        'Plant Variety Protection (PVP)',
        'Geographical Indication (GI)',
        'Trademark',
        'Industrial Design',
        'Trade Secret'
    ],

    // Patent categories grouped by technical field
    'patent_categories' => [
        'Biotechnology & Genetic Inventions' => [
            'Novel genes and nucleotide sequences',
            'Transgenic plants and methods of producing them',
            'Gene-editing techniques (e.g., CRISPR applications specific to crops)',
            'Novel microbial strains (biofertilizers, biopesticides)',
            'Tissue culture and micropropagation methods'
        ],
        'Agrochemicals & Biochemical Compositions' => [
            'New active chemical compounds (herbicides, pesticides, fungicides)',
            'Synergistic formulations of known compounds',
            'Adjuvants, surfactants, safeners',
            'Controlled-release or nano-encapsulated delivery systems'
        ],
        'Advanced Machinery, Robotics & Automation' => [
            'Autonomous field vehicles and novel control systems',
            'AI/ML-powered vision systems for scouting/harvesting',
            'Novel harvesting mechanisms',
            'Precision application systems with real-time sensor feedback'
        ],
        'Novel Processes & Methods' => [
            'Innovative cultivation or husbandry techniques',
            'Methods for pest/disease diagnosis or prediction',
            'Unique food processing or preservation methods',
            'Methods for producing new agricultural products'
        ],
        'Digital Agriculture & Decision Support Systems' => [
            'Proprietary algorithms for yield prediction or irrigation scheduling',
            'Novel blockchain systems for traceability',
            'Sensor fusion and data interpretation platforms',
            'Remote sensing analytics for agronomic decisions'
        ],
        'Sensors & Monitoring Equipment' => [
            'Novel chemical sensors for soil nutrients',
            'Advanced IoT systems for microclimate monitoring',
            'Non-destructive quality testing devices'
        ]
    ],

    // Utility model categories (practical incremental innovations)
    'utility_model_categories' => [
        'Agricultural Hand Tools & Implements' => [
            'Improved hoes, sickles, pruning shears, rakes',
            'Ergonomic handle modifications',
            'Multi-function hand tools'
        ],
        'Farm Machinery Attachments & Accessories' => [
            'Improved ploughshares, harrow discs, seed drill components',
            'Jigs, brackets, attachments for tractors',
            'Local-crop specific threshing/winnowing modifications'
        ],
        'Post-Harvest & Storage Equipment' => [
            'Improved grain silos, drying racks, solar dryers',
            'Manual sorting/grading/packaging devices',
            'Low-cost moisture/temperature monitors for storage'
        ],
        'Irrigation & Water Management Devices' => [
            'Improved drip emitters or sprinkler heads',
            'Moisture-activated irrigation controllers',
            'Low-energy water lifting or distribution mechanisms'
        ],
        'Animal Husbandry Equipment' => [
            'Improved milking machine components',
            'Feeding troughs and waterers',
            'Poultry cages, nest boxes, bee hives improvements'
        ],
        'Propagation & Nursery Tools' => [
            'Grafting and budding tools',
            'Improved seedling trays and potting devices',
            'Simple seed treatment or coating apparatus'
        ],
        'Structures & Protective Installations' => [
            'Greenhouse or shade-net support structures',
            'Windbreaks, frost protection covers, hail nets',
            'Low-cost fencing and animal enclosures'
        ]
    ],

    // Other IP categories supported by the registry
    'other_ip' => [
        'Plant Variety Protection (PVP)',
        'Geographical Indication (GI)',
        'Trademark',
        'Industrial Design',
        'Trade Secret'
    ],

    // Additional filters and taxonomies
    'technical_fields' => [
        'Biotechnology', 'Chemicals', 'Machinery', 'Digital Agriculture', 'Sensors', 'Processing', 'Irrigation', 'Post-harvest'
    ],

    'crop_livestock' => [
        'Cereals', 'Horticulture (Vegetables)', 'Fruits', 'Dairy', 'Poultry', 'Livestock', 'Forestry'
    ],

    'value_chain_stages' => [
        'Inputs', 'Production', 'Post-harvest', 'Processing', 'Distribution', 'Retail'
    ]
];
