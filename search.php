<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Get search parameters
$location = trim($_GET['location'] ?? '');
$type = $_GET['type'] ?? '';
$price_range = $_GET['price_range'] ?? '';
$status = $_GET['status'] ?? 'for_sale';

// Build search filters
$filters = [];
if (!empty($location)) $filters['location'] = $location;
if (!empty($type)) $filters['type'] = $type;
if (!empty($price_range)) $filters['price_range'] = $price_range;
$filters['status'] = $status;

$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 12;

// Get search results
$result = getProperties($pdo, $page, $per_page, $filters);
$properties = $result['properties'];
$total_pages = $result['pages'];
$current_page = $result['current_page'];
$total_properties = $result['total'];

// Get unique property types for filter
$property_types = ['house', 'apartment', 'condo', 'townhouse', 'land', 'commercial'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - RealEstate</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <section class="hero" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);">
        <div class="hero-content">
            <h1>Search Results</h1>
            <p>
                <?php if (!empty($location)): ?>
                    Properties in <?php echo htmlspecialchars($location); ?>
                <?php else: ?>
                    All available properties
                <?php endif; ?>
            </p>
        </div>
    </section>

    <section class="filters-section" style="background-color: white; padding: 2rem 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div class="container">
            <form class="filters-form" method="GET" action="">
                <div class="filter-group">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" placeholder="Enter location" 
                           value="<?php echo htmlspecialchars($location); ?>">
                </div>
                
                <div class="filter-group">
                    <label for="type">Property Type</label>
                    <select id="type" name="type">
                        <option value="">All Types</option>
                        <?php foreach ($property_types as $type_option): ?>
                            <option value="<?php echo $type_option; ?>" 
                                    <?php echo $type === $type_option ? 'selected' : ''; ?>>
                                <?php echo ucfirst($type_option); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="price_range">Price Range</label>
                    <select id="price_range" name="price_range">
                        <option value="">Any Price</option>
                        <option value="0-200000" <?php echo $price_range === '0-200000' ? 'selected' : ''; ?>>$0 - $200,000</option>
                        <option value="200000-400000" <?php echo $price_range === '200000-400000' ? 'selected' : ''; ?>>$200,000 - $400,000</option>
                        <option value="400000-600000" <?php echo $price_range === '400000-600000' ? 'selected' : ''; ?>>$400,000 - $600,000</option>
                        <option value="600000+" <?php echo $price_range === '600000+' ? 'selected' : ''; ?>>$600,000+</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="for_sale" <?php echo $status === 'for_sale' ? 'selected' : ''; ?>>For Sale</option>
                        <option value="for_rent" <?php echo $status === 'for_rent' ? 'selected' : ''; ?>>For Rent</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
                
                <div class="filter-group">
                    <a href="properties.php" class="clear-filters">Clear Filters</a>
                </div>
            </form>
        </div>
    </section>

    <section class="search-results" style="padding: 3rem 0;">
        <div class="container">
            <div class="results-header" style="margin-bottom: 2rem;">
                <h2>Search Results</h2>
                <div class="results-stats" style="color: #666; margin-bottom: 1rem;">
                    <p>
                        <?php if (!empty($location) || !empty($type) || !empty($price_range)): ?>
                            Showing <?php echo count($properties); ?> of <?php echo $total_properties; ?> properties
                            <?php if (!empty($location)): ?>in <?php echo htmlspecialchars($location); ?><?php endif; ?>
                            <?php if (!empty($type)): ?>of type <?php echo ucfirst($type); ?><?php endif; ?>
                        <?php else: ?>
                            Showing <?php echo count($properties); ?> of <?php echo $total_properties; ?> properties
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if (!empty($location) || !empty($type) || !empty($price_range)): ?>
                    <div class="active-filters" style="margin-bottom: 1rem;">
                        <strong>Active Filters:</strong>
                        <?php if (!empty($location)): ?>
                            <span class="filter-tag" style="background: #007bff; color: white; padding: 0.25rem 0.5rem; border-radius: 4px; margin: 0 0.25rem; font-size: 0.9rem;">
                                Location: <?php echo htmlspecialchars($location); ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($type)): ?>
                            <span class="filter-tag" style="background: #28a745; color: white; padding: 0.25rem 0.5rem; border-radius: 4px; margin: 0 0.25rem; font-size: 0.9rem;">
                                Type: <?php echo ucfirst($type); ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($price_range)): ?>
                            <span class="filter-tag" style="background: #ffc107; color: #333; padding: 0.25rem 0.5rem; border-radius: 4px; margin: 0 0.25rem; font-size: 0.9rem;">
                                Price: <?php echo $price_range === '600000+' ? '$600,000+' : '$' . str_replace('-', ' - $', $price_range); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if (empty($properties)): ?>
                <div class="no-results" style="text-align: center; padding: 4rem 2rem; color: #666;">
                    <i class="fas fa-search" style="font-size: 4rem; color: #ddd; margin-bottom: 1rem;"></i>
                    <h3>No properties found</h3>
                    <p>Try adjusting your search criteria or browse all properties.</p>
                    <div class="no-results-actions" style="margin-top: 2rem;">
                        <a href="properties.php" class="btn btn-primary" style="margin-right: 1rem;">
                            <i class="fas fa-home"></i> View All Properties
                        </a>
                        <a href="index.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Back to Home
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="properties-grid">
                    <?php foreach ($properties as $property): ?>
                        <div class="property-card">
                            <div class="property-image">
                                <img src="<?php echo htmlspecialchars($property['main_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($property['title']); ?>">
                                <div class="property-price">$<?php echo number_format($property['price']); ?></div>
                                <div class="property-status"><?php echo ucfirst(str_replace('_', ' ', $property['status'])); ?></div>
                            </div>
                            <div class="property-info">
                                <h3><?php echo htmlspecialchars($property['title']); ?></h3>
                                <p class="property-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($property['location']); ?>
                                </p>
                                <div class="property-details">
                                    <?php if ($property['bedrooms']): ?>
                                        <span><i class="fas fa-bed"></i> <?php echo $property['bedrooms']; ?> Beds</span>
                                    <?php endif; ?>
                                    <?php if ($property['bathrooms']): ?>
                                        <span><i class="fas fa-bath"></i> <?php echo $property['bathrooms']; ?> Baths</span>
                                    <?php endif; ?>
                                    <?php if ($property['sqft']): ?>
                                        <span><i class="fas fa-ruler-combined"></i> <?php echo number_format($property['sqft']); ?> sqft</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($property['agent_name']): ?>
                                    <p class="property-agent">
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($property['agent_name']); ?>
                                    </p>
                                <?php endif; ?>
                                <a href="property.php?id=<?php echo $property['id']; ?>" class="view-details-btn">View Details</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination" style="display: flex; justify-content: center; align-items: center; gap: 0.5rem; margin-top: 3rem;">
                        <?php if ($current_page > 1): ?>
                            <a href="?<?php echo http_build_query(array_merge($filters, ['page' => $current_page - 1])); ?>" 
                               style="display: inline-block; padding: 0.5rem 1rem; border: 1px solid #e1e5e9; border-radius: 6px; text-decoration: none; color: #333; transition: all 0.3s ease;">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $current_page - 2); $i <= min($total_pages, $current_page + 2); $i++): ?>
                            <?php if ($i == $current_page): ?>
                                <span class="current" style="display: inline-block; padding: 0.5rem 1rem; border: 1px solid #007bff; border-radius: 6px; background-color: #007bff; color: white;">
                                    <?php echo $i; ?>
                                </span>
                            <?php else: ?>
                                <a href="?<?php echo http_build_query(array_merge($filters, ['page' => $i])); ?>" 
                                   style="display: inline-block; padding: 0.5rem 1rem; border: 1px solid #e1e5e9; border-radius: 6px; text-decoration: none; color: #333; transition: all 0.3s ease;">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($current_page < $total_pages): ?>
                            <a href="?<?php echo http_build_query(array_merge($filters, ['page' => $current_page + 1])); ?>" 
                               style="display: inline-block; padding: 0.5rem 1rem; border: 1px solid #e1e5e9; border-radius: 6px; text-decoration: none; color: #333; transition: all 0.3s ease;">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
    <script src="assets/js/main.js"></script>
</body>
</html>
