<x-app-shell title="Manage Assignments">
    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                
                <h2 class="text-2xl font-bold mb-6 text-gray-800">Create New Assignment Slot</h2>

                @if(session('success'))
                    <div style="background-color: #d1fae5; color: #065f46; padding: 12px; border-radius: 6px; margin-bottom: 20px;">
                        {{ session('success') }}
                    </div>
                @endif

                <form action="{{ route('admin.assignments.store') }}" method="POST">
                    @csrf 
                    
                    <div class="mb-4" style="margin-bottom: 15px;">
                        <label class="block text-gray-700 font-bold mb-2">Assignment Title</label>
                        <input type="text" name="title" required placeholder="e.g. A2 Design Process" 
                               style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                    </div>

                    <div style="display: flex; gap: 20px; margin-bottom: 15px;">
                        <div style="flex: 1;">
                            <label class="block text-gray-700 font-bold mb-2">Due Date & Time</label>
                            <input type="datetime-local" name="due_date" required 
                                   style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                        </div>
                        <div style="flex: 1;">
                            <label class="block text-gray-700 font-bold mb-2">Points (Optional)</label>
                            <input type="number" name="points" placeholder="e.g. 100" 
                                   style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                        </div>
                    </div>

                    <div class="mb-6" style="margin-bottom: 20px;">
                        <label class="block text-gray-700 font-bold mb-2">Instructions for Students</label>
                        <textarea name="instructions" rows="5" placeholder="Please prepare the SRS document..." 
                                  style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;"></textarea>
                    </div>

                    <button type="submit" 
                            style="background-color: #4f46e5; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">
                        Publish Assignment
                    </button>
                </form>

            </div>
        </div>
    </div>
</x-app-shell>