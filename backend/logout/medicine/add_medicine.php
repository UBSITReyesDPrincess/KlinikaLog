<?php
include 'dbconn.php';
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <form>
        <table>
            <tr>
                <td>Medicine Name</td>
                <td><input type="text" name="medicine_name" id="medicine_name"></td>
            </tr>
            <tr>
                <td>Medicine Type</td>
                <td><input type="text" name="medicine_type" id="medicine_type"></td>
            </tr>
            <tr>
                <td>Medicine Price</td>
                <td><input type="text" name="medicine_price" id="medicine_price"></td>
            </tr>
            <tr>
                <td>Medicine Quantity</td>
                <td><input type="text" name="medicine_quantity" id="medicine_quantity"></td>
            </tr>
            <tr>
                <td><input type="submit" value="Add Medicine"></td>
            </tr>


</table>   

    </form>
</body>
</html>