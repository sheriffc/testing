<?php
/**
 * Purchase Order Approval Test
 * Verifies that purchase order status updates work correctly
 */

require_once 'config.php';
require_once 'classes/Database.php';

$db = Database::getInstance();

echo "=" . str_repeat("=", 78) . "\n";
echo "PURCHASE ORDER APPROVAL TEST\n";
echo "=" . str_repeat("=", 78) . "\n\n";

// Get a purchase order in draft status
$draftOrder = $db->fetchOne("SELECT id, po_number, status FROM purchase_orders WHERE status = 'draft' LIMIT 1");

if ($draftOrder) {
    echo "Found draft purchase order:\n";
    echo "  ID: {$draftOrder['id']}\n";
    echo "  PO Number: {$draftOrder['po_number']}\n";
    echo "  Status: {$draftOrder['status']}\n\n";
    
    echo "Testing Status Transitions:\n";
    echo "-" . str_repeat("-", 78) . "\n";
    
    $poId = $draftOrder['id'];
    $statuses = ['draft' => 'pending', 'pending' => 'approved', 'approved' => 'ordered'];
    
    foreach ($statuses as $from => $to) {
        // Get current status
        $po = $db->fetchOne("SELECT status FROM purchase_orders WHERE id = ?", [$poId]);
        
        if ($po['status'] === $from) {
            try {
                // Update status
                $db->update('purchase_orders', ['status' => $to], 'id = ?', [$poId]);
                
                // Verify update
                $updated = $db->fetchOne("SELECT status FROM purchase_orders WHERE id = ?", [$poId]);
                
                if ($updated['status'] === $to) {
                    echo "✓ $from → $to: SUCCESS\n";
                } else {
                    echo "✗ $from → $to: FAILED (status still {$updated['status']})\n";
                }
            } catch (Exception $e) {
                echo "✗ $from → $to: ERROR - " . $e->getMessage() . "\n";
            }
        } else {
            echo "⊘ $from → $to: SKIPPED (current status is {$po['status']})\n";
        }
    }
    
    // Test cancellation
    echo "\nTesting Cancellation:\n";
    echo "-" . str_repeat("-", 78) . "\n";
    
    try {
        $db->update('purchase_orders', ['status' => 'cancelled'], 'id = ?', [$poId]);
        $cancelled = $db->fetchOne("SELECT status FROM purchase_orders WHERE id = ?", [$poId]);
        
        if ($cancelled['status'] === 'cancelled') {
            echo "✓ Cancellation: SUCCESS\n";
        } else {
            echo "✗ Cancellation: FAILED\n";
        }
    } catch (Exception $e) {
        echo "✗ Cancellation: ERROR - " . $e->getMessage() . "\n";
    }
} else {
    echo "⚠️  No draft purchase orders found in database.\n";
    echo "\nTo test, navigate to a purchase order in draft status and click 'Submit for Approval'.\n";
}

echo "\n" . "=" . str_repeat("=", 78) . "\n";
?>
