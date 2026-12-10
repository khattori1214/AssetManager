function test1() {
    $assetItem = AssetItem::find(test1);

    $asset = Asset::findLoan($assetItem->asset_item_id);

    $assetOrigin = Asset::findLoanOrigin($assetItem->asset_id);

    $this->assertEqual($aaset->asset_id, $assetOrigin->asset_id);
}