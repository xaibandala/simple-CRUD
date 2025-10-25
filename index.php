<?php
// Include database configuration
require_once 'config.php';

// Handle batch update of multiple employee records
if (isset($_POST['ids']) && is_array($_POST['ids'])) {
    
    $ids = $_POST['ids'];
    $fullNames = $_POST['fullName'] ?? [];
    $empCodes = $_POST['empCode'] ?? [];
    $salaries = $_POST['salary'] ?? [];
    $cities = $_POST['city'] ?? [];
    
    $successCount = 0;
    $errorCount = 0;
    
    
    $existingCodes = [];
    foreach ($empCodes as $index => $code) {
        if (!empty($code)) {
            
            if (in_array($code, $existingCodes)) {
                echo "<script>
                    alert('Duplicate employee code found in batch update: $code');
                    window.location.href = '" . $_SERVER['PHP_SELF'] . "';
                </script>";
                exit();
            }
            $existingCodes[] = $code;
            
            
            $currentId = $ids[$index] ?? null;
            
            
            if (isDuplicateEmployee($conn, $code, $currentId)) {
                echo "<script>
                    alert('Employee code $code already exists in the database for another employee.');
                    window.location.href = '" . $_SERVER['PHP_SELF'] . "';
                </script>";
                exit();
            }
        }
    }

    
    $sql = "UPDATE employees SET full_name=?, emp_code=?, salary=?, city=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }
    
    
    $stmt->bind_param("ssssi", $fullName, $empCode, $salary, $city, $id);
    
    foreach ($ids as $index => $id) {
        $fullName = $fullNames[$index] ?? '';
        $empCode = $empCodes[$index] ?? '';
        $salary = $salaries[$index] ?? '';
        $city = $cities[$index] ?? '';
        
        if (!empty($fullName)) {
            $result = $stmt->execute();
            if ($result === false) {
                $errorCount++;
                error_log("Error updating record ID $id: " . $stmt->error);
            } else {
                $successCount++;
            }
        } else {
            $errorCount++;
        }
    }
    
    $stmt->close();
    
    if ($successCount > 0 || $errorCount === 0) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } else {
        echo "Error: Updated $successCount records. Failed to update $errorCount records.";
    }
} elseif (isset($_POST['update_id'])) {
    
    $id = $_POST['update_id'];
    $fullName = $_POST['fullName'][0] ?? '';
    $empCode = $_POST['empCode'][0] ?? '';
    $salary = $_POST['salary'][0] ?? '';
    $city = $_POST['city'][0] ?? '';
    
    
    if (isDuplicateEmployee($conn, $empCode, $id)) {
        echo "<script>
            alert('Duplicate entry! Employee code already exists.');
            window.history.back();
        </script>";
        exit();
    }
    
    $sql = "UPDATE employees SET full_name=?, emp_code=?, salary=?, city=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }
    
    $stmt->bind_param("ssssi", $fullName, $empCode, $salary, $city, $id);
    
    if ($stmt->execute()) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } else {
        echo "Error updating record: " . $stmt->error;
    }
    $stmt->close();
}

// Handle form submission for new employee(s)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['fullName'])) {
    
        $fullNames = $_POST['fullName'];
        $empCodes = $_POST['empCode'] ?? array_fill(0, count($fullNames), '');
        $salaries = $_POST['salary'] ?? array_fill(0, count($fullNames), '');
        $cities = $_POST['city'] ?? array_fill(0, count($fullNames), '');
        
        $successCount = 0;
        $errorCount = 0;
        
        foreach ($fullNames as $index => $fullName) {
            $empCode = $empCodes[$index] ?? '';
            $salary = $salaries[$index] ?? '';
            $city = $cities[$index] ?? '';
            
            if (!empty($fullName)) {
                
                if (isDuplicateEmployee($conn, $empCode)) {
                    echo "<script>
                        alert('Duplicate entry! Employee code already exists.');
                        window.location.href = '" . $_SERVER['PHP_SELF'] . "';
                    </script>";
                    exit();
                }
                
                $sql = "INSERT INTO employees (full_name, emp_code, salary, city) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                
                if ($stmt === false) {
                    error_log('Prepare failed: ' . $conn->error);
                    $errorCount++;
                    continue;
                }
                
                $bound = $stmt->bind_param("ssss", $fullName, $empCode, $salary, $city);
                if ($bound === false) {
                    error_log('Bind param failed: ' . $stmt->error);
                    $errorCount++;
                    continue;
                }
                
                $executed = $stmt->execute();
                if ($executed === false) {
                    error_log('Execute failed: ' . $stmt->error);
                    $errorCount++;
                } else {
                    $successCount++;
                }
                
                $stmt->close();
            }
        }
        
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}

// Handle single record deletion
if (isset($_GET['delete_id'])) {
    
    $id = $_GET['delete_id'];
    $sql = "DELETE FROM employees WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
// Handle batch deletion of multiple records
} elseif (isset($_GET['delete_ids']) && is_array($_GET['delete_ids'])) {
    
    $ids = array_map('intval', $_GET['delete_ids']); 
    if (!empty($ids)) {
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $sql = "DELETE FROM employees WHERE id IN ($placeholders)";
        $stmt = $conn->prepare($sql);
        
        
        $types = str_repeat('i', count($ids));
        $stmt->bind_param($types, ...$ids);
        
        if ($stmt->execute()) {
            header("Location: ".$_SERVER['PHP_SELF']);
            exit();
        } else {
            echo "Error deleting records: " . $conn->error;
        }
    }
}

// Fetch all employees from database, ordered by ID in descending order (newest first)
$employees = [];
$result = $conn->query("SELECT * FROM employees ORDER BY id DESC");
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Sayon na CRUD Project</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <div class="form-container">
            <form id="employeeForm" method="POST" action="" autocomplete="off" onsubmit="handleFormSubmit(this, event);">
                <div id="loading" style="display: none; margin-bottom: 15px; color: #4CAF50; font-weight: bold;">
                    Saving data, please wait...
                </div>
                <div id="employeeFields">
                    <div class="employee-entry">
                        <div class="form-group">
                            <label>Pangan*</label>
                            <label class="validation-error hide">This field is required.</label>
                            <input type="text" name="fullName[]" class="fullName" required>
                        </div>
                        <div class="form-group">
                            <label>Employee code</label>
                            <input type="text" name="empCode[]" class="empCode">
                        </div>
                        <div class="form-group">
                            <label>Sweldo</label>
                            <input type="text" name="salary[]" class="salary">
                        </div>
                        <div class="form-group">
                            <label>Taga asa diay ka</label>
                            <input type="text" name="city[]" class="city">
                        </div>
                        <hr class="employee-separator">
                    </div>
                </div>
                <div class="form-action-buttons">
                    <button type="button" onclick="addMoreFields()" class="add-more">Add More Employee</button>
                    <button type="submit" class="save-all">Save tanan bai</button>
                </div>
            </form>
        </div>

        <table class="list" id="employeeList">
            <thead>
                <tr>
                    <th>Select</th>
                    <th>Pangan</th>
                    <th>Employee code</th>
                    <th>Sweldo</th>
                    <th>Taga asa diay ka</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="employeeTableBody">
                <?php foreach ($employees as $employee): ?>
                <tr>
                    <td><input type="checkbox" class="employee-checkbox" value="<?php echo $employee['id']; ?>"></td>
                    <td><?php echo htmlspecialchars($employee['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($employee['emp_code']); ?></td>
                    <td><?php echo htmlspecialchars($employee['salary']); ?></td>
                    <td><?php echo htmlspecialchars($employee['city']); ?></td>
                    <td>
                        <a href="#" onclick="editEmployee(<?php echo $employee['id']; ?>)" class="edit">Edit</a>
                        <a href="?delete_id=<?php echo $employee['id']; ?>" onclick="return confirm('Are you sure you want to delete this employee?')" class="delete">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6">
                        <button type="button" onclick="editSelected()" class="edit-selected">Edit Selected</button>
                        <button type="button" onclick="deleteSelected()" class="delete-selected">Delete Selected</button>
                        <button type="button" id="updateAllBtn" onclick="updateAllSelected()" class="update-all" style="display: none;">Update All</button>
                        <button type="button" id="cancelEditBtn" onclick="cancelEdit()" class="cancel-edit" style="display: none;">Cancel</button>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
    <script>
        // JavaScript code for employee management functionality
        var selectedRow = null;  // Tracks the currently selected row for editing
        let employeeCounter = 1; // Counter for generating unique employee entry IDs
        
        // Handles editing a single employee
        function editEmployee(id) {
            // Find the row with the matching ID
            const rows = document.querySelectorAll('#employeeTableBody tr');
            let employeeData = null;
            
            rows.forEach(row => {
                const rowId = row.querySelector('input[type="checkbox"]').value;
                if (parseInt(rowId) === id) {
                    employeeData = {
                        id: id,
                        fullName: row.cells[1].textContent,
                        empCode: row.cells[2].textContent,
                        salary: row.cells[3].textContent,
                        city: row.cells[4].textContent
                    };
                }
            });
            
            if (employeeData) {
                // Clear the form
                document.getElementById('employeeFields').innerHTML = '';
                
                // Create a form with the employee data
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                form.className = 'employee-entry';
                form.id = 'editForm';
                
                form.innerHTML = `
                    <input type="hidden" name="update_id" value="${employeeData.id}">
                    <div class="form-group">
                        <label>Pangan*</label>
                        <input type="text" name="fullName[]" value="${employeeData.fullName}" required>
                    </div>
                    <div class="form-group">
                        <label>Employee code</label>
                        <input type="text" name="empCode[]" value="${employeeData.empCode}">
                    </div>
                    <div class="form-group">
                        <label>Sweldo</label>
                        <input type="text" name="salary[]" value="${employeeData.salary}">
                    </div>
                    <div class="form-group">
                        <label>Taga asa diay ka</label>
                        <input type="text" name="city[]" value="${employeeData.city}">
                    </div>
                    <div class="form-action-buttons">
                        <button type="submit" class="save-all">Update Employee</button>
                        <button type="button" onclick="window.location.href='index.php'" class="cancel-edit">Cancel</button>
                    </div>
                `;
                
                // Add the form to the page
                document.getElementById('employeeFields').appendChild(form);
                
                // Scroll to the form
                form.scrollIntoView({ behavior: 'smooth' });
            } else {
                alert('Employee data not found');
            }
            
            return false;
        }
        
        // Displays a temporary success message to the user
        function showSuccessMessage(message) {
            
            let messageDiv = document.getElementById('successMessage');
            
            if (!messageDiv) {
                messageDiv = document.createElement('div');
                messageDiv.id = 'successMessage';
                messageDiv.className = 'success-message';
                document.body.appendChild(messageDiv);
            }
            
            messageDiv.textContent = message;
            messageDiv.classList.add('show');
            
            setTimeout(() => {
                messageDiv.classList.remove('show');
                setTimeout(() => {
                    if (messageDiv && messageDiv.parentNode) {
                        messageDiv.parentNode.removeChild(messageDiv);
                    }
                }, 300);
            }, 3000);
        }

        // Adds a new set of employee input fields to the form
        function addMoreFields() {
            const employeeFields = document.getElementById('employeeFields');
            const newEntry = document.createElement('div');
            newEntry.className = 'employee-entry';
            newEntry.innerHTML = `
                <div class="form-group">
                    <label>Pangan*</label>
                    <label class="validation-error hide">This field is required.</label>
                    <input type="text" name="fullName[]" class="fullName" required>
                </div>
                <div class="form-group">
                    <label>Employee code</label>
                    <input type="text" name="empCode[]" class="empCode">
                </div>
                <div class="form-group">
                    <label>Sweldo</label>
                    <input type="text" name="salary[]" class="salary">
                </div>
                <div class="form-group">
                    <label>Taga asa diay ka</label>
                    <input type="text" name="city[]" class="city">
                </div>
                <button type="button" class="remove-entry" onclick="this.closest('.employee-entry').remove()">Remove</button>
                <hr class="employee-separator">
            `;
            employeeFields.appendChild(newEntry);
            employeeCounter++;
        }

        // Handles form submission with validation
        function handleFormSubmit(form, event) {
            const loading = document.getElementById('loading');
            
            if (document.getElementById('updateAllBtn').style.display === 'inline-block') {
                if (event) event.preventDefault();
                updateAllSelected();
            } else {
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        const errorLabel = field.parentElement.querySelector('.validation-error');
                        if (errorLabel) {
                            errorLabel.classList.remove('hide');
                        }
                    }
                });
                
                if (!isValid) {
                    if (event) event.preventDefault();
                    alert('Please fill in all required fields.');
                    return false;
                }
                
                if (loading) loading.style.display = 'block';
                
                const form = event ? event.target : document.getElementById('employeeForm');
                form.addEventListener('submit', function onFormSubmit() {
                    showSuccessMessage('Employee added successfully!');
                }, { once: true });
                
                return true;
            }
        }

        // Returns an array of currently selected employee rows and their checkboxes
        function getSelectedRows() {
            const checkboxes = document.querySelectorAll('.employee-checkbox:checked');
            return Array.from(checkboxes).map(checkbox => ({
                row: checkbox.closest('tr'),
                checkbox: checkbox
            }));
        }

        // Populates the form with selected employee data for batch editing
        function editSelected() {
            const selected = getSelectedRows();
            if (selected.length === 0) {
                alert('Please select at least one employee to edit.');
                return;
            }
            
            window.selectedRows = selected;
            
            document.getElementById('updateAllBtn').style.display = 'inline-block';
            document.getElementById('cancelEditBtn').style.display = 'inline-block';
            document.querySelector('.add-more').style.display = 'none';
            document.querySelector('.save-all').style.display = 'none';
            
            const formContainer = document.getElementById('employeeFields');
            formContainer.innerHTML = '';
            
            selected.forEach((item, index) => {
                const row = item.row;
                const cells = row.cells;
                
                const entryDiv = document.createElement('div');
                entryDiv.className = 'employee-entry';
                entryDiv.innerHTML = `
                    <h4>Editing Employee #${index + 1}</h4>
                    <div class="form-group">
                        <label>Full Name*</label>
                        <input type="text" name="fullName[]" value="${cells[1].textContent}" required>
                    </div>
                    <div class="form-group">
                        <label>Employee Code</label>
                        <input type="text" name="empCode[]" value="${cells[2].textContent}">
                    </div>
                    <div class="form-group">
                        <label>Salary</label>
                        <input type="text" name="salary[]" value="${cells[3].textContent}">
                    </div>
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city[]" value="${cells[4].textContent}">
                    </div>
                    <input type="hidden" name="ids[]" value="${item.checkbox.value}">
                `;
                formContainer.appendChild(entryDiv);
            });
            
            document.querySelector('form').scrollIntoView({ behavior: 'smooth' });
        }

        // Handles the submission of batch-edited employee data
        function updateAllSelected() {
            const form = document.getElementById('employeeForm');
            const loading = document.getElementById('loading');
            
            let isValid = true;
            const nameInputs = form.querySelectorAll('input[name="fullName[]"]');
            const ids = form.querySelectorAll('input[name="ids[]"]');
            

            if (nameInputs.length !== ids.length) {
                alert('Error: Form data is invalid. Please try again.');
                return;
            }
            
            
            nameInputs.forEach(input => {
                if (!input.value.trim()) {
                    isValid = false;
                    input.style.borderColor = 'red';
                } else {
                    input.style.borderColor = '';
                }
            });
            
            if (!isValid) {
                alert('Please fill in all required fields.');
                return;
            }
            
            
            form.method = 'POST';
            form.action = ''; 
            
            
            const existingUpdateId = form.querySelector('input[name="update_id"]');
            if (existingUpdateId) {
                existingUpdateId.remove();
            }
            
            if (loading) loading.style.display = 'block';
            form.submit();
        }

        function cancelEdit() {
            const form = document.getElementById('employeeForm');
            form.reset();
            
            document.getElementById('updateAllBtn').style.display = 'none';
            document.getElementById('cancelEditBtn').style.display = 'none';
            document.querySelector('.add-more').style.display = 'inline-block';
            document.querySelector('.save-all').style.display = 'inline-block';
            
            const formContainer = document.getElementById('employeeFields');
            formContainer.innerHTML = '';
            
            const checkboxes = document.querySelectorAll('.employee-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
        }

        // Deletes all selected employee records after confirmation
        function deleteSelected() {
            const checkboxes = document.querySelectorAll('.employee-checkbox:checked');
            if (checkboxes.length === 0) {
                alert('Please select at least one employee to delete');
                return;
            }
            
            if (confirm('Are you sure you want to delete the selected employees?')) {
                
                const form = document.createElement('form');
                form.method = 'GET';
                form.action = window.location.pathname; 
                
                
                checkboxes.forEach(checkbox => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'delete_ids[]';
                    input.value = checkbox.value;
                    form.appendChild(input);
                });
                
                
                document.body.appendChild(form);
                form.submit();
                
                
                const loading = document.getElementById('loading');
                if (loading) loading.style.display = 'block';
            }
        }

        function onDelete(td) {
            if (confirm('Are you sure you want to delete this employee?')) {
                const row = td.parentElement.parentElement;
                const id = row.cells[0].querySelector('input[type="checkbox"]').value;
                window.location.href = `?delete_id=${id}`;
            }
        }
        
        let isEditMode = false;
        let originalButtonText = '';

        // Deletes a single employee record after confirmation
        function deleteEmployee(button) {
            
            const formContainer = document.getElementById('employeeFields');
            formContainer.innerHTML = '';
            
            
            const row = button.closest('tr');
            const cells = row.cells;
            
            
            const entryDiv = document.createElement('div');
            entryDiv.className = 'employee-entry';
            entryDiv.innerHTML = `
                <h4>Editing Employee</h4>
                <div class="form-group">
                    <label>Pangan*</label>
                    <input type="text" name="fullName[]" class="fullName" value="${cells[1].textContent}" required>
                </div>
                <div class="form-group">
                    <label>Employee code</label>
                    <input type="text" name="empCode[]" class="empCode" value="${cells[2].textContent}">
                </div>
                <div class="form-group">
                    <label>Sweldo</label>
                    <input type="text" name="salary[]" class="salary" value="${cells[3].textContent}">
                </div>
                <div class="form-group">
                    <label>Taga asa diay ka</label>
                    <input type="text" name="city[]" class="city" value="${cells[4].textContent}">
                </div>
                <input type="hidden" name="update_id" value="${id}">
            `;
            
            formContainer.appendChild(entryDiv);
            
            
            const addMoreBtn = document.querySelector('.add-more');
            const saveAllBtn = document.querySelector('.save-all');
            
            
            if (!isEditMode) {
                originalButtonText = {
                    addMore: addMoreBtn.textContent,
                    saveAll: saveAllBtn.textContent
                };
            }
            
            
            addMoreBtn.textContent = 'Update Employee';
            saveAllBtn.textContent = 'Cancel';
            
            
            if (!isEditMode) {
                addMoreBtn._originalOnClick = addMoreBtn.onclick;
                saveAllBtn._originalOnClick = saveAllBtn.onclick;
            }
            
            
            addMoreBtn.onclick = function() {
                const form = document.getElementById('employeeForm');
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;
                
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.style.borderColor = 'red';
                    } else {
                        field.style.borderColor = '';
                    }
                });
                
                if (isValid) {
                   
                    if (confirm('Are you sure you want to update this employee?')) {
                        form.submit();
                    }
                } else {
                    alert('Please fill in all required fields.');
                }
            };
            
            saveAllBtn.onclick = function() {
                cancelEdit();
            };
            
            isEditMode = true;
            
            
            document.querySelector('form').scrollIntoView({ behavior: 'smooth' });
            
            return false; 
        }
        
        function cancelEdit() {
            if (!confirm('Are you sure you want to cancel? Any unsaved changes will be lost.')) {
                return;
            }
            window.location.href = 'index.php';
            
            
            const addMoreBtn = document.querySelector('.add-more');
            const saveAllBtn = document.querySelector('.save-all');
            
            if (originalButtonText) {
                addMoreBtn.textContent = originalButtonText.addMore;
                saveAllBtn.textContent = originalButtonText.saveAll;
                
               
                if (addMoreBtn._originalOnClick) {
                    addMoreBtn.onclick = addMoreBtn._originalOnClick;
                } else {
                    addMoreBtn.onclick = addMoreFields;
                }
                
                if (saveAllBtn._originalOnClick) {
                    saveAllBtn.onclick = saveAllBtn._originalOnClick;
                } else {
                    saveAllBtn.onclick = null; 
                }
            }
            
            
            const inputs = document.querySelectorAll('input');
            inputs.forEach(input => {
                input.style.borderColor = '';
            });
            
            isEditMode = false;
            
            
            addMoreFields();
            
           
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        
        document.addEventListener('DOMContentLoaded', function() {
           
            const employeeFields = document.getElementById('employeeFields');
            if (employeeFields.children.length === 0) {
               
                addMoreFields();
            }
            
          
            const addMoreBtn = document.querySelector('.add-more');
            const saveAllBtn = document.querySelector('.save-all');
            
            if (addMoreBtn && saveAllBtn) {
                originalButtonText = {
                    addMore: addMoreBtn.textContent,
                    saveAll: saveAllBtn.textContent
                };
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
