# Tri thức nghiệp vụ Sài Gòn CMC

Tài liệu hướng dẫn sử dụng ứng dụng bán và quản lý vật liệu xây dựng Sài Gòn CMC. Đối chiếu với mã ứng dụng Laravel nhánh Thien ngày 29/10/2026. Nội dung áp dụng theo chức năng và quyền được cấu hình trong hệ thống.

Tài liệu chứa quy trình và quy tắc chung. Giá, tồn khả dụng theo kho, số dư công nợ, ngày giao dự kiến và trạng thái hồ sơ phải tra cứu dữ liệu hiện hành hoặc người phụ trách. Các thông tin trong tài liệu không xác nhận đã có thanh toán, phê duyệt hay bàn giao cho một hồ sơ cụ thể.

## Luồng tổng thể

Luồng cần hợp đồng: khách gửi yêu cầu báo giá → kinh doanh xử lý báo giá → quản lý duyệt chiết khấu nếu phát sinh → khách chấp nhận báo giá → xử lý đơn và hợp đồng theo trạng thái → quản lý duyệt hợp đồng → khách xác nhận → kinh doanh ghi nhận hợp đồng đã ký → kế toán ghi nhận thanh toán, lập hóa đơn và phát lệnh khi đủ điều kiện → kho xuất hàng → giao nhận bàn giao. Các bước phải đáp ứng trạng thái và quyền tương ứng.

Luồng nhận tại kho: khách đặt đơn nhận tại kho → kinh doanh xác nhận hoặc từ chối có lý do → kế toán ghi nhận đủ tiền và thực hiện hóa đơn/lệnh xuất → kho xuất và bàn giao cho người nhận. Đơn nhận tại kho không đi theo yêu cầu hợp đồng của luồng giao hàng cần hợp đồng.

## Tài khoản và quyền

### Đăng ký tài khoản để làm gì?

Khách hàng đăng ký để sử dụng cổng khách hàng, gửi yêu cầu báo giá, đặt đơn nhận tại kho và theo dõi hồ sơ của mình. Quy trình đăng ký có xác thực OTP theo email.

### OTP đăng ký không dùng được thì làm gì?

Kiểm tra đúng email đã yêu cầu mã và sử dụng mã còn hạn. Mã sai, hết hạn hoặc vượt số lần thử sẽ bị từ chối; cần yêu cầu mã mới theo thời gian chờ của giao diện.

### Quên mật khẩu thì xử lý thế nào?

Dùng chức năng quên mật khẩu và nhập email khôi phục của tài khoản. Mở liên kết được gửi qua email và đặt mật khẩu mới theo yêu cầu biểu mẫu.

### Hệ thống có những vai trò nào?

Các vai trò mặc định gồm khách hàng, kinh doanh, kho, kế toán, giao nhận, quản lý và quản trị viên. Các thao tác thực tế còn phụ thuộc quyền được gán cho vai trò.

### Khách hàng có xem được hồ sơ của khách khác không?

Cổng khách hàng ràng buộc hồ sơ với tài khoản đang đăng nhập. Không được dùng mã hồ sơ do người khác cung cấp để suy đoán hoặc tiết lộ dữ liệu riêng tư.

## Danh mục và giỏ hàng

### Xem thông tin vật liệu ở đâu?

Mở danh mục và trang chi tiết sản phẩm để xem thông tin đang được công bố. Giá và tồn kho phải lấy từ dữ liệu hiện hành, không suy ra từ số liệu mẫu trong tài liệu.

### Giá tham khảo có đặt mua trực tiếp được không?

Sản phẩm thuộc diện giá tham khảo cần gửi yêu cầu báo giá. Bộ phận kinh doanh xử lý mức giá và điều kiện trước khi khách chấp nhận giao dịch.

### Có thể nhập số lượng lẻ không?

Điều này phụ thuộc đơn vị vật liệu. Vật liệu đếm theo đơn vị nguyên cần số nguyên; vật liệu dạng khối hoặc khối lượng có thể cho phép phần lẻ trong độ chính xác hệ thống hỗ trợ.

### Thêm vào giỏ đã tạo đơn chưa?

Giỏ hàng phục vụ việc chọn vật liệu và số lượng. Khách cần gửi yêu cầu báo giá hoặc xác nhận đặt đơn nhận tại kho để tạo hồ sơ tương ứng.

### Sản phẩm hết hàng thì xử lý thế nào?

Cần xem kho và lượng khả dụng hiện tại. Với hồ sơ thiếu hàng, kinh doanh hoặc kho xử lý theo luồng phù hợp; chatbot không được hứa ngày có hàng nếu chưa có thông tin được xác nhận.

## Báo giá

### Gửi yêu cầu báo giá như thế nào?

Khách chọn vật liệu, số lượng và cung cấp địa chỉ giao hàng theo biểu mẫu yêu cầu báo giá. Kinh doanh tiếp nhận yêu cầu để xử lý giá và phản hồi cho khách.

### Ai gửi báo giá cho khách?

Nhân viên có quyền gửi báo giá thực hiện thao tác này. Báo giá có thông tin đơn giá và ngày hết hạn, đồng thời có thể ghi thông tin dự kiến có hàng hoặc vật liệu thay thế.

### Khách có sửa hoặc rút yêu cầu báo giá được không?

Khách chỉ có thể sửa hoặc rút yêu cầu thuộc về mình khi yêu cầu còn chưa được xử lý. Khi đã chuyển bước, cần liên hệ kinh doanh để xử lý theo trạng thái hồ sơ.

### Báo giá giảm giá có phải chờ duyệt không?

Luồng báo giá có cơ chế duyệt chiết khấu. Hồ sơ chờ duyệt không được coi là báo giá đã sẵn sàng để khách chấp nhận; người phê duyệt phải đáp ứng điều kiện độc lập.

### Báo giá hết hạn có chấp nhận được không?

Hệ thống từ chối chấp nhận báo giá hết hạn. Khách cần liên hệ kinh doanh để được cập nhật hoặc xử lý lại báo giá.

## Đơn hàng và hợp đồng

### Có những hướng mua hàng nào?

Ứng dụng hỗ trợ luồng yêu cầu báo giá dẫn tới hợp đồng và luồng đơn nhận tại kho. Điều kiện hợp đồng, thanh toán và bàn giao phụ thuộc hướng mua hàng và trạng thái hồ sơ.

### Đơn nhận tại kho có cần thanh toán đủ không?

Đơn nhận tại kho phải thanh toán đủ trước khi xuất và bàn giao. Đơn còn phải đi qua bước xử lý xác nhận của kinh doanh và các điều kiện kế toán, kho liên quan.

### Khách hủy đơn nhận tại kho khi nào?

Khách có thể hủy đơn nhận tại kho thuộc về mình khi chưa thanh toán và đáp ứng điều kiện trạng thái. Việc hủy giải phóng phần hàng đã dành cho đơn theo nghiệp vụ hệ thống.

### Kinh doanh từ chối đơn cần gì?

Nhân viên xử lý phải nhập lý do từ chối. Kết quả được lưu để khách biết vì sao đơn không được tiếp tục xử lý.

### Ai lập hợp đồng?

Nhân viên có quyền tạo hợp đồng lập hồ sơ từ đơn đã đủ điều kiện. Hợp đồng có điều khoản thanh toán, điều khoản giao hàng và lịch thanh toán phù hợp với giá trị giao dịch.

### Hợp đồng đi qua những bước nào?

Luồng thông thường gồm lập nháp, trình quản lý duyệt, khách xác nhận nội dung và ghi nhận bản hợp đồng đã ký. Nếu bị yêu cầu sửa, hồ sơ phải được chỉnh sửa và tiếp tục theo bước được phép.

### Quản lý duyệt hợp đồng là đã ký chưa?

Phê duyệt nội bộ và ghi nhận hợp đồng đã ký là các bước riêng. Hệ thống còn yêu cầu điều kiện xác nhận của khách và chứng từ trước khi ghi nhận ký.

### Có thể tự duyệt hợp đồng mình vừa lập không?

Các luồng duyệt có kiểm soát tính độc lập của người phê duyệt. Người lập, sửa hoặc trình phiên bản hợp đồng liên quan không được tự duyệt trái điều kiện hệ thống.

### Hợp đồng đã ký có hủy tùy ý được không?

Luồng hủy hợp đồng chỉ cho phép khi hợp đồng chưa ký và phải có lý do. Hồ sơ đã ký cần được xử lý theo nghiệp vụ phù hợp, không dùng thao tác hủy trước ký.

## Thanh toán

### Ai ghi nhận tiền khách thanh toán?

Nhân viên có quyền ghi nhận thanh toán, mặc định là kế toán hoặc quản trị viên, thực hiện trên công nợ phù hợp. Việc khách thông báo đã chuyển tiền chưa tự chứng minh giao dịch đã được kế toán ghi nhận.

### Có thanh toán vượt số còn nợ được không?

Nghiệp vụ ghi nhận thanh toán kiểm tra số tiền dương và không vượt số dư công nợ được phép thu hoặc chi. Nếu dữ liệu không phù hợp, hệ thống từ chối thao tác.

### Lịch thanh toán có nhiều đợt được không?

Có. Tổng số tiền các đợt phải bằng giá trị công nợ hoặc hợp đồng tương ứng, và tổng đợt bắt buộc trước xuất phải khớp tiền cọc theo quy tắc hệ thống.

### Tiền thu được phân bổ vào các đợt thế nào?

Hệ thống phân bổ nguồn thu theo thứ tự các đợt vào phần nghĩa vụ còn thiếu. Một khoản thu có thể được chia cho nhiều đợt và được lưu trong lịch sử phân bổ.

### Đã phân bổ tiền thì có ghi đè lịch thanh toán được không?

Không được ghi đè lịch đã phát sinh phân bổ hoặc gắn với hợp đồng đã ký theo điều kiện nghiệp vụ. Cách này bảo vệ lịch sử nghĩa vụ và tiền đã ghi nhận.

### Đợt sau bàn giao đến hạn khi nào?

Đợt sau bàn giao có thể tính ngày đến hạn từ thời điểm bàn giao thực tế cộng số ngày cấu hình. Một số lịch cũ chưa xác định số ngày cần được xác nhận lại, không được tự đoán hạn thanh toán.

### Thanh toán rồi sao vẫn chưa xuất hàng?

Cần kiểm tra hợp đồng, các đợt bắt buộc trước xuất, hóa đơn và lệnh xuất của kế toán. Có tiền đã ghi nhận chưa đồng nghĩa mọi điều kiện xuất hàng đã hoàn tất.

### Ai lập hóa đơn và phát lệnh xuất?

Kế toán hoặc người có quyền tương ứng lập hóa đơn và phát lệnh xuất khi đơn đủ điều kiện. Kho tiếp tục thực hiện xuất kho theo lệnh, không thay thế bước kiểm soát tài chính.

## Công nợ khách hàng

### Phải thu và phải trả khác nhau thế nào?

Phải thu là nghĩa vụ khách còn cần thanh toán cho cửa hàng. Phải trả là nghĩa vụ cửa hàng cần thanh toán cho nhà cung cấp; hai hướng công nợ có đối tượng và luồng xử lý khác nhau.

### Đối chiếu công nợ khách là gì?

Kế toán tạo bản chốt dữ liệu công nợ tại ngày và kỳ được chọn rồi gửi khách xem. Đây là hồ sơ đối chiếu có dữ liệu snapshot để theo dõi việc xác nhận hoặc báo chênh lệch.

### Khách thấy công nợ không khớp thì làm gì?

Khách mở bản đối chiếu đã được gửi và phản hồi chênh lệch kèm mô tả khoản chưa khớp. Kế toán tiếp nhận và ghi nội dung xử lý; phản hồi của khách không tự tạo giao dịch thu tiền.

### Thanh toán sau ngày chốt có đổi bản đối chiếu cũ không?

Bản đối chiếu là ảnh chụp dữ liệu của kỳ chốt. Giao dịch về sau không được tự coi là đã nằm trong snapshot cũ; cần xem hồ sơ đối chiếu hoặc kỳ phù hợp.

### Khoản ghi có của khách dùng để làm gì?

Khoản ghi có có thể được kế toán xử lý hoàn tiền hoặc cấn trừ khi đủ điều kiện. Cấn trừ phải vào khoản phải thu phù hợp của cùng khách và không vượt số dư được sử dụng.

## Nhà cung cấp

### Nhà cung cấp có vai trò đăng nhập mặc định không?

Ma trận vai trò mặc định không có vai trò nhà cung cấp. Hồ sơ nhà cung cấp, khoản phải trả và chứng từ xác nhận được nhân viên có quyền quản lý trong ứng dụng.

### Chứng từ xác nhận NCC có làm giảm công nợ không?

Luồng này ghi nhận nội dung xác nhận và tệp bằng chứng gắn với khoản phải trả. Nó không tự tạo thanh toán hoặc tự thay đổi số dư công nợ.

### Chứng từ NCC cần thông tin gì?

Cần chọn khoản phải trả phù hợp, nhập người liên hệ, ngày và nội dung xác nhận, kèm tệp chứng từ. Nếu liên kết một giao dịch thanh toán thì giao dịch phải thuộc đúng công nợ đã chọn.

### Chứng từ NCC hỗ trợ tệp nào?

Service chấp nhận PDF, JPEG hoặc PNG hợp lệ với dung lượng không quá 10 MB. Ngày xác nhận không được ở tương lai và tệp được lưu riêng tư.

## Kho và nhập hàng

### Nhập hàng qua những vai trò nào?

Kho lập đề xuất nhập với nhà cung cấp, kho nhận và các dòng vật liệu. Quản lý duyệt đề xuất; sau khi được duyệt, kho ghi nhận lượng hàng thực nhận.

### Lập đề xuất nhập đã tăng tồn chưa?

Chưa. Việc lập hoặc duyệt đề xuất không đồng nghĩa đã nhận hàng; tồn kho thay đổi khi ghi nhận thực nhận qua chứng từ phù hợp.

### Hàng nhận thiếu hoặc hỏng xử lý thế nào?

Kho ghi nhận lượng thực nhận và lập sự vụ nhà cung cấp khi cần. Sự vụ cần có nội dung và được cập nhật kết quả làm việc, không được ghi nhận vượt lượng được phép.

### Kiểm kê có sửa tồn ngay không?

Kho lập phiếu với lượng đếm thực tế và lý do, sau đó người có quyền duyệt độc lập xử lý. Khi duyệt, hệ thống còn kiểm tra tồn sổ có thay đổi sau thời điểm kiểm kê để tránh áp dụng số liệu cũ.

### Tồn kho hiển thị và hàng khả dụng có giống nhau không?

Có thể khác vì một phần hàng đã dành cho đơn nhận tại kho. Cần tra cứu theo đúng kho và các điều kiện giữ hàng; không được lấy một con số tồn chung để hứa giao cho mọi đơn.

## Giao nhận

### Sau khi kế toán phát lệnh thì ai xuất hàng?

Kho kiểm tra điều kiện đơn và tồn thực tế trước khi xuất. Sau xuất, đơn được xử lý nhận tại kho hoặc lập chuyến giao theo phương thức giao nhận.

### Đơn nhận tại kho hoàn tất như thế nào?

Sau khi thanh toán đủ, lập hóa đơn, phát lệnh và xuất kho theo điều kiện, kho ghi nhận bàn giao tại kho cùng tên người nhận. Bàn giao là bước riêng với thao tác xuất kho.

### Chuyến giao có những bước chính nào?

Kho lập chuyến với thông tin đơn vị vận chuyển, phương tiện và lộ trình. Nhân viên giao nhận xác nhận nhận hàng, sau đó ghi người nhận và tình trạng khi bàn giao.

### Giao hàng có sự cố thì làm gì?

Ghi nhận kết quả bàn giao và tình trạng sự cố theo biểu mẫu. Chuyến ở trạng thái sự cố có thể được lên lịch giao lại với phương tiện và lịch trình phù hợp.

### Có ghép nhiều đơn vào một lộ trình được không?

Có luồng ghép từ ít nhất hai chuyến đủ điều kiện. Hệ thống có thể kiểm tra tải trọng, thể tích, thứ tự điểm giao và tọa độ khi người dùng cung cấp dữ liệu tương ứng.

## Đổi trả

### Khách yêu cầu đổi trả khi nào?

Khách yêu cầu trên đơn thuộc về mình khi đáp ứng điều kiện đơn đã giao và mặt hàng hợp lệ. Số lượng yêu cầu không được vượt phần hàng đã giao còn được phép xử lý.

### Đổi trả đi qua những bước nào?

Khách gửi yêu cầu, giao nhận thu hồi và ghi biên bản, kho kiểm tra tình trạng. Sau đó kho xử lý hàng đổi hoặc kế toán xử lý điều chỉnh công nợ cho hàng trả theo loại hồ sơ.

### Đổi hàng có tự giảm công nợ không?

Luồng đổi hàng tập trung thu hồi và cấp hàng thay thế. Không được coi thao tác đổi hàng là thao tác trả hàng giảm công nợ; các loại hồ sơ có cách xử lý khác nhau.

### Không đủ hàng thay thế thì sao?

Luồng đổi hàng hỗ trợ đề xuất nhập bổ sung khi thiếu hàng. Kho có thể chọn nhà cung cấp phù hợp để lập đề xuất nếu chưa có lịch sử nhập đủ để xác định tự động.

### Trả hàng có được hoàn tiền ngay không?

Hàng cần được thu hồi và kho kiểm tra trước khi kế toán xử lý. Khi giá trị trả liên quan phần tiền đã thu, hệ thống có thể tạo khoản ghi có để hoàn hoặc cấn trừ theo điều kiện, không mặc định tự chuyển tiền qua ngân hàng.

## Báo cáo và quản trị

### Báo cáo do ai lập và ai duyệt?

Người có quyền tạo báo cáo lập hồ sơ theo phạm vi được phép. Người có quyền duyệt thực hiện bước đánh giá độc lập; dữ liệu báo cáo cần được đọc theo bộ lọc và thời điểm chốt của hồ sơ.

### Đổi giá sản phẩm có áp dụng ngay không?

Hệ thống có quy trình đề xuất thay đổi danh mục và giá. Dữ liệu được áp dụng khi đề xuất được phê duyệt đúng điều kiện, không phải mọi nhân viên đều sửa giá trực tiếp.

### Chatbot có tự thanh toán hoặc duyệt hồ sơ được không?

Tài liệu tri thức dùng để giải thích và hướng dẫn. Các thao tác nghiệp vụ phải thực hiện qua chức năng ứng dụng với tài khoản đủ quyền; câu trả lời của chatbot không phải bằng chứng giao dịch đã được thực hiện.

### Không có dữ liệu giá hoặc số dư thì chatbot trả lời gì?

Cần nói rõ chưa có dữ liệu hiện hành để xác nhận và hướng dẫn người dùng mở màn hình phù hợp hoặc liên hệ người phụ trách. Không được tự tạo giá, tồn kho, lịch giao, số dư hay kết quả phê duyệt.

## Căn cứ nghiệp vụ

Các quy tắc được đối chiếu từ routes/web.php; app/Support/PermissionMatrix.php; app/Services/CommerceWorkflow.php; FulfillmentWorkflow.php; PaymentScheduleWorkflow.php; DebtReconciliationWorkflow.php; SupplierDebtConfirmationWorkflow.php; cùng các controller tài khoản, cửa hàng, nhân viên và tài liệu tri thức trong ứng dụng Laravel. Khi ứng dụng đổi quy trình, cần cập nhật và lập chỉ mục lại tài liệu.
