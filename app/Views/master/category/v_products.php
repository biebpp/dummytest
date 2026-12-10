<div class="table-responsive">
    <input type="hidden" id="categoryid" name="categoryid" value="<?= esc($categoryid) ?>">
    <table id="table-product" class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>No.</th>
                <th>Product Name</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Image</th>
            </tr>
        </thead>
    </table>
</div>

<script>
    $('#table-product').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '<?= base_url("category/datatableProduct/" . $categoryid) ?>',
            type: 'POST'
        }
    });
</script>