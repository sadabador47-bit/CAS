@extends('customer.layouts.account')

@section('title', 'Profile & Settings — CampusStore')

@section('account_content')
@php
    $oldStr = static fn (string $k, mixed $fb = ''): string => is_string($v = old($k)) ? $v : (string) $fb;
@endphp
<div class="space-y-6">
    
    <!-- Profile Info Form -->
    <div class="bg-white p-4 sm:p-6 lg:p-8 rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs space-y-5 sm:space-y-6">
        <div class="flex items-center gap-4">
            <x-user-avatar :user="$user" class="w-16 h-16 sm:w-20 sm:h-20 text-2xl ring-1 ring-slate-200" />
            <div class="min-w-0">
                <h1 class="text-lg sm:text-xl font-black text-slate-900">Personal Information</h1>
                <p class="text-xs text-slate-500">Update your personal contact information</p>
            </div>
        </div>

        <form action="{{ route('customer.profile.update') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                <div class="space-y-1.5">
                    <label class="font-bold text-slate-700">Full Name *</label>
                    <input type="text" name="name" value="{{ $oldStr('name', $user->name) }}" required class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-[#0057FF]">
                </div>

                <div class="space-y-1.5">
                    <label class="font-bold text-slate-700">Mobile Phone *</label>
                    <input type="tel" inputmode="tel" name="phone" value="{{ $oldStr('phone', $user->phone) }}" required placeholder="017xxxxxxxx" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-[#0057FF]">
                </div>

                <div class="space-y-1.5 sm:col-span-2">
                    <label class="font-bold text-slate-700">Email Address <span class="text-slate-400 font-normal">(Optional)</span></label>
                    <input type="email" name="email" value="{{ $oldStr('email', $user->email ?? '') }}" placeholder="yourname@gmail.com (optional)" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-[#0057FF]">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-[#0057FF] hover:bg-[#0046D5] text-white font-bold rounded-xl shadow-xs transition cursor-pointer">
                    Save Changes
                </button>
            </div>
        </form>
    </div>

    <!-- Saved Shipping Addresses (Multiple Address Book) -->
    @php
        $hasAddressErrors = $errors->hasAny(['label', 'recipient_name', 'district', 'upazila', 'address']);
        $savedAddressesPayload = $addresses->map(fn ($a) => [
            'id' => $a->id,
            'label' => $a->label,
            'recipient_name' => $a->recipient_name,
            'phone' => $a->phone,
            'email' => $a->email ?? '',
            'district' => $a->district,
            'upazila' => $a->upazila,
            'address' => $a->address,
            'is_default' => (bool) $a->is_default,
            'update_url' => route('customer.addresses.update', $a),
        ])->values();
    @endphp
    <div class="bg-white p-4 sm:p-6 lg:p-8 rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs space-y-5 sm:space-y-6"
         x-data="{
            showForm: {{ $hasAddressErrors ? 'true' : 'false' }},
            editingId: null,
            formAction: '{{ route('customer.addresses.store') }}',
            label: {{ \Illuminate\Support\Js::from($oldStr('label', 'Home')) }},
            recipientName: {{ \Illuminate\Support\Js::from($oldStr('recipient_name', $user->name)) }},
            phone: {{ \Illuminate\Support\Js::from($oldStr('phone', $user->phone)) }},
            email: {{ \Illuminate\Support\Js::from($oldStr('email', $user->email ?? '')) }},
            selectedDistrict: {{ \Illuminate\Support\Js::from($oldStr('district', $user->city ?? '')) }},
            selectedUpazila: {{ \Illuminate\Support\Js::from($oldStr('upazila', $user->upazila ?? '')) }},
            streetAddress: {{ \Illuminate\Support\Js::from($oldStr('address', '')) }},
            isDefault: {{ old('is_default') ? 'true' : 'false' }},
            locations: {{ \Illuminate\Support\Js::from($bdLocations) }},
            districtLabels: {{ \Illuminate\Support\Js::from($bdDistrictLabels) }},
            upazilaLabels: {{ \Illuminate\Support\Js::from($bdUpazilaLabels) }},
            savedAddresses: {{ \Illuminate\Support\Js::from($savedAddressesPayload) }},
            get upazilas() {
                if (!this.selectedDistrict || !this.locations[this.selectedDistrict]) return [];
                return this.locations[this.selectedDistrict];
            },
            onDistrictChange() {
                this.selectedUpazila = '';
            },
            openCreate() {
                this.editingId = null;
                this.formAction = '{{ route('customer.addresses.store') }}';
                this.label = 'Home';
                this.recipientName = {{ \Illuminate\Support\Js::from($user->name ?? '') }};
                this.phone = {{ \Illuminate\Support\Js::from($user->phone ?? '') }};
                this.email = {{ \Illuminate\Support\Js::from($user->email ?? '') }};
                this.selectedDistrict = '';
                this.selectedUpazila = '';
                this.streetAddress = '';
                this.isDefault = this.savedAddresses.length === 0;
                this.showForm = true;
            },
            openEdit(addr) {
                this.editingId = addr.id;
                this.formAction = addr.update_url;
                this.label = addr.label || 'Home';
                this.recipientName = addr.recipient_name || '';
                this.phone = addr.phone || '';
                this.email = addr.email || '';
                this.selectedDistrict = addr.district || '';
                this.$nextTick(() => {
                    this.selectedUpazila = addr.upazila || '';
                });
                this.streetAddress = addr.address || '';
                this.isDefault = !!addr.is_default;
                this.showForm = true;
            }
         }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg sm:text-xl font-black text-slate-900">Saved Shipping Addresses</h2>
                <p class="text-xs text-slate-500">Save multiple delivery locations (Home, Office, Hall) for quick selection in Cart & Checkout</p>
            </div>
            <button type="button" @click="openCreate()"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-[#0057FF] hover:bg-[#0046D5] text-white text-xs font-bold rounded-xl shadow-xs transition shrink-0 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                <span>ডেলিভারি ঠিকানা যোগ করুন</span>
            </button>
        </div>

        @if($addresses->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($addresses as $addr)
                    <div class="p-4 rounded-2xl border {{ $addr->is_default ? 'border-[#0057FF] bg-blue-50/40 ring-1 ring-[#0057FF]/20' : 'border-slate-200 bg-slate-50/50' }} flex flex-col justify-between gap-3">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                        {{ $addr->label }}
                                    </span>
                                    @if($addr->is_default)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-[#0057FF]">
                                            Default
                                        </span>
                                    @endif
                                </div>
                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ mb_strtolower(trim($addr->district), 'UTF-8') === 'dhaka' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-white text-slate-500 border border-slate-200' }}">
                                    {{ mb_strtolower(trim($addr->district), 'UTF-8') === 'dhaka' ? 'Dhaka Rate' : 'Outside Dhaka' }}
                                </span>
                            </div>

                            <div class="text-xs font-bold text-slate-900 pt-1">
                                {{ $addr->recipient_name }} <span class="font-semibold text-slate-500">• {{ $addr->phone }}</span>
                            </div>
                            <p class="text-[11px] font-semibold text-slate-700">{{ $addr->formatted_location }}</p>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $addr->address }}</p>
                        </div>

                        <div class="pt-2 border-t border-slate-200/70 flex items-center justify-between gap-2 text-[11px]">
                            <div class="flex items-center gap-3">
                                <button type="button" @click="openEdit(savedAddresses.find(a => a.id === {{ $addr->id }}))"
                                    class="font-bold text-blue-600 hover:text-blue-800 cursor-pointer">
                                    Edit
                                </button>
                                @if(!$addr->is_default)
                                    <form action="{{ route('customer.addresses.default', $addr) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="font-bold text-[#0057FF] hover:text-[#0046D5] cursor-pointer">
                                            Set Default
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <form action="{{ route('customer.addresses.destroy', $addr) }}" method="POST" onsubmit="return confirm('Delete this saved address?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-4 rounded-2xl bg-slate-50 border border-dashed border-slate-300 text-xs text-slate-500 text-center">
                No saved addresses yet. Add your Home, Office, or Campus Hall address for faster cart estimates and checkout.
            </div>
        @endif

        <!-- Add / Edit Address Form -->
        <div x-show="showForm" x-cloak class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="text-sm font-bold text-slate-900" x-text="editingId ? 'Edit Saved Address' : 'Add New Shipping Address'"></h3>
                <button type="button" @click="showForm = false" class="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer">Cancel</button>
            </div>

            <form :action="formAction" method="POST" class="space-y-4 text-xs">
                @csrf
                <template x-if="editingId">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="space-y-1.5">
                    <label class="font-bold text-slate-700 block">Address Label *</label>
                    <div class="flex items-center gap-2 flex-wrap">
                        @foreach(['Home', 'Office', 'Hall', 'Other'] as $presetLabel)
                            <button type="button" @click="label = '{{ $presetLabel }}'"
                                :class="label === '{{ $presetLabel }}' ? 'bg-[#0057FF] text-white border-[#0057FF]' : 'bg-white text-slate-700 border-slate-300 hover:border-slate-400'"
                                class="px-3 py-1 rounded-lg border text-[11px] font-bold transition cursor-pointer">
                                {{ $presetLabel }}
                            </button>
                        @endforeach
                        <input type="text" name="label" x-model="label" required maxlength="40" placeholder="Custom label"
                            class="px-3 py-1.5 border border-slate-300 rounded-lg bg-white text-xs w-36 focus:outline-hidden focus:ring-2 focus:ring-[#0057FF]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="space-y-1.5">
                        <label class="font-bold text-slate-700">Full Name (নাম) *</label>
                        <input type="text" name="recipient_name" x-model="recipientName" required placeholder="e.g. Tanvir Ahmed"
                            class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-[#0057FF]">
                    </div>

                    <div class="space-y-1.5">
                        <label class="font-bold text-slate-700">Phone Number (ফোন নম্বর) *</label>
                        <input type="tel" inputmode="tel" name="phone" x-model="phone" required placeholder="e.g. 01711223344"
                            class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-[#0057FF]">
                    </div>

                    <div class="space-y-1.5 sm:col-span-2">
                        <label class="font-bold text-slate-700">Email Address (ইমেইল)</label>
                        <input type="email" name="email" x-model="email" placeholder="e.g. tanvir@gmail.com (optional)"
                            class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-[#0057FF]">
                    </div>

                    <div class="space-y-1.5">
                        <label class="font-bold text-slate-700">District (জেলা) *</label>
                        <x-searchable-select
                            name="district"
                            model="selectedDistrict"
                            options="Object.keys(locations)"
                            labels="districtLabels"
                            placeholder="'জেলা নির্বাচন করুন'"
                            search-placeholder="জেলা খুঁজুন (বাংলা / English)..."
                            on-change="onDistrictChange()" />
                    </div>

                    <div class="space-y-1.5">
                        <label class="font-bold text-slate-700">Thana / Upazila (থানা / উপজেলা) *</label>
                        <x-searchable-select
                            name="upazila"
                            model="selectedUpazila"
                            options="upazilas"
                            labels="upazilaLabels"
                            placeholder="selectedDistrict ? 'থানা / উপজেলা নির্বাচন করুন' : 'আগে জেলা নির্বাচন করুন'"
                            search-placeholder="থানা / উপজেলা খুঁজুন (বাংলা / English)..."
                            disabled="!selectedDistrict" />
                    </div>

                    <div class="space-y-1.5 sm:col-span-2">
                        <label class="font-bold text-slate-700">Complete Delivery Address (সম্পূর্ণ ডেলিভারি ঠিকানা) *</label>
                        <textarea name="address" x-model="streetAddress" rows="2" required placeholder="e.g. Room 304, Shahidullah Hall, DU / House 12, Road 4, Dhanmondi"
                            class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-[#0057FF]"></textarea>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="is_default" value="1" x-model="isDefault" class="rounded border-slate-300 text-[#0057FF] focus:ring-[#0057FF]">
                    <span>Set as default shipping address</span>
                </label>

                <div class="flex items-center gap-2 pt-1">
                    <button type="submit" class="px-5 py-2.5 bg-[#0057FF] hover:bg-[#0046D5] text-white font-bold rounded-xl shadow-xs transition cursor-pointer">
                        <span x-text="editingId ? 'Update Address' : 'Save Address'"></span>
                    </button>
                    <button type="button" @click="showForm = false" class="px-4 py-2.5 bg-white border border-slate-300 text-slate-700 font-bold rounded-xl hover:bg-slate-100 transition cursor-pointer">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Password Change Form -->
    <div class="bg-white p-4 sm:p-6 lg:p-8 rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs space-y-5 sm:space-y-6">
        <div>
            <h2 class="text-lg sm:text-xl font-black text-slate-900">Change Password</h2>
            <p class="text-xs text-slate-500">Ensure your account is protected with a strong password</p>
        </div>

        <form action="{{ route('customer.password.update') }}" method="POST" class="space-y-4 text-xs max-w-md">
            @csrf
            <div class="space-y-1.5">
                <label class="font-bold text-slate-700">Current Password *</label>
                <input type="password" name="current_password" required class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-[#0057FF]">
            </div>

            <div class="space-y-1.5">
                <label class="font-bold text-slate-700">New Password *</label>
                <input type="password" name="password" required class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-[#0057FF]">
            </div>

            <div class="space-y-1.5">
                <label class="font-bold text-slate-700">Confirm New Password *</label>
                <input type="password" name="password_confirmation" required class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-base sm:text-xs focus:outline-hidden focus:ring-2 focus:ring-[#0057FF]">
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl shadow-xs transition cursor-pointer">
                    Update Password
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
